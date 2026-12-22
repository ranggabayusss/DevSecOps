#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
  cat <<'USAGE'
Usage:
  scripts/deploy-k8s-with-rollback.sh APP_IMAGE WEB_IMAGE --confirm [NAMESPACE]

Both image references must be immutable registry digests, for example:
  registry.example.com/unknown-rider/app@sha256:<64-hex-digest>
  registry.example.com/unknown-rider/web@sha256:<64-hex-digest>

The script updates app, worker, and web Deployments, waits for rollout health,
and restores their previous images automatically if an update or rollout fails.
It does not run database migrations or roll back persistent data.
USAGE
}

if [[ "$#" -lt 3 || "$#" -gt 4 || "$3" != "--confirm" ]]; then
  usage >&2
  exit 2
fi

app_image="$1"
web_image="$2"
namespace="${4:-unknown-rider}"

if [[ ! "$app_image" =~ @sha256:[a-f0-9]{64}$ ]]; then
  printf 'APP_IMAGE must use an immutable sha256 digest.\n' >&2
  exit 2
fi

if [[ ! "$web_image" =~ @sha256:[a-f0-9]{64}$ ]]; then
  printf 'WEB_IMAGE must use an immutable sha256 digest.\n' >&2
  exit 2
fi

context="$(kubectl config current-context)"
printf 'Kubernetes context: %s\nNamespace: %s\n' "$context" "$namespace"
kubectl get deployments app web worker --namespace "$namespace"

previous_app_image="$(kubectl get deployment app --namespace "$namespace" -o jsonpath='{.spec.template.spec.containers[?(@.name=="app")].image}')"
previous_worker_image="$(kubectl get deployment worker --namespace "$namespace" -o jsonpath='{.spec.template.spec.containers[?(@.name=="worker")].image}')"
previous_web_image="$(kubectl get deployment web --namespace "$namespace" -o jsonpath='{.spec.template.spec.containers[?(@.name=="web")].image}')"

if [[ -z "$previous_app_image" || -z "$previous_worker_image" || -z "$previous_web_image" ]]; then
  printf 'Could not determine all current Deployment images; refusing to continue.\n' >&2
  exit 1
fi

release_started=false

rollback_on_failure() {
  local exit_code=$?
  local rollback_failed=0

  trap - ERR

  if [[ "$release_started" != true ]]; then
    exit "$exit_code"
  fi

  printf 'Release failed; restoring previous application images.\n' >&2
  set +e
  kubectl set image deployment/app "app=$previous_app_image" --namespace "$namespace" || rollback_failed=1
  kubectl set image deployment/worker "worker=$previous_worker_image" --namespace "$namespace" || rollback_failed=1
  kubectl set image deployment/web "web=$previous_web_image" --namespace "$namespace" || rollback_failed=1
  kubectl rollout status deployment/app --namespace "$namespace" --timeout=180s || rollback_failed=1
  kubectl rollout status deployment/worker --namespace "$namespace" --timeout=180s || rollback_failed=1
  kubectl rollout status deployment/web --namespace "$namespace" --timeout=180s || rollback_failed=1

  if [[ "$rollback_failed" -ne 0 ]]; then
    printf 'AUTOMATIC ROLLBACK NEEDS OPERATOR ATTENTION. Follow docs/operations/INCIDENT_RESPONSE_AND_ROLLBACK.md.\n' >&2
  else
    printf 'Previous images are healthy again.\n' >&2
  fi

  exit "$exit_code"
}

trap rollback_on_failure ERR
release_started=true

kubectl set image deployment/app "app=$app_image" --namespace "$namespace"
kubectl set image deployment/worker "worker=$app_image" --namespace "$namespace"
kubectl set image deployment/web "web=$web_image" --namespace "$namespace"

kubectl rollout status deployment/app --namespace "$namespace" --timeout=180s
kubectl rollout status deployment/worker --namespace "$namespace" --timeout=180s
kubectl rollout status deployment/web --namespace "$namespace" --timeout=180s

trap - ERR
printf 'Release succeeded. App and worker image: %s\nWeb image: %s\n' "$app_image" "$web_image"
