# Incident Response and Rollback Runbook — Unknown Rider

**Status:** operational baseline; adapt the owner/contact placeholders before production use.

## 1. Scope and responsibilities

Use this runbook for suspected account compromise, repeated authentication failures, application unavailability, an unsafe release, or suspected data exposure.

Before production use, assign these roles and record the real contact path in the team's approved internal system:

- **Incident lead:** coordinates severity, decisions, and updates.
- **Application operator:** investigates application and Kubernetes health; performs release rollback.
- **Data owner:** approves database recovery and validates data integrity.
- **Communications owner:** prepares stakeholder or user notifications.

Do not put personal phone numbers, passwords, webhook URLs, kubeconfig files, or other credentials in this repository.

## 2. Severity and escalation

- **SEV-1:** confirmed credential/data exposure, active unauthorized access, or broad production outage. Page the incident lead and application operator immediately; involve the data owner if persistence or user data may be affected.
- **SEV-2:** repeated security alerts, partial outage, or a release affecting a subset of users. Notify the incident lead and application operator promptly.
- **SEV-3:** isolated non-production issue or low-impact finding. Record an owner and remediation deadline.

The Loki rule `RepeatedFailedLogins` fires after more than five failed-login audit events in five minutes. Prometheus rules alert when `/up` fails for one minute or remains slower than 2.5 seconds for five minutes. In the local observability profile, Alertmanager forwards alerts to the internal `alert-receiver`, which logs alert name/severity only. Configure an approved external receiver in `docker/observability/alertmanager.yml` only when required; do not commit its URL or secret.

## 3. Triage and evidence preservation

1. Record the alert name, first-seen time in UTC, affected environment, release/image digests, and incident lead.
2. In Grafana, inspect the Loki data source for `{service="laravel"}` and the relevant `event` text. Review Prometheus targets and active alerts for availability incidents.
3. Restrict access to affected accounts or services only when the incident lead approves the action. Preserve relevant log exports and Kubernetes events before deleting or restarting workloads.
4. Do not copy secrets, session tokens, passwords, or full `.env` values into tickets or this repository. Store evidence in the team's access-controlled incident location.
5. Keep a chronological decision and action log, including commands, operator, timestamps, and outcomes.

## 4. Containment and recovery

### Suspected account compromise

- Disable or reset the affected account through the approved administrative process.
- Revoke active sessions/credentials as appropriate and rotate any exposed credentials through the secret manager.
- Review related `auth.*` and administrative audit events in the central log store.

### Unsafe Kubernetes release

Use the release helper for a new immutable-digest release. It automatically restores the prior app, worker, and web images if a rollout command fails or a rollout does not become healthy:

```bash
bash scripts/deploy-k8s-with-rollback.sh \
  registry.example.com/unknown-rider/app@sha256:<64-hex-digest> \
  registry.example.com/unknown-rider/web@sha256:<64-hex-digest> \
  --confirm unknown-rider
```

The helper performs a Kubernetes deployment change. Review the current context and namespace before invoking it. It does not update the scheduler CronJob or migration Job, apply database migrations, or restore persistent data; coordinate those components and schema changes separately in the release plan.

For a manual incident rollback to the previous Kubernetes Deployment revisions, use the approved context and namespace, then verify every rollout:

```bash
kubectl rollout undo deployment/app -n unknown-rider
kubectl rollout undo deployment/worker -n unknown-rider
kubectl rollout undo deployment/web -n unknown-rider
kubectl rollout status deployment/app -n unknown-rider --timeout=180s
kubectl rollout status deployment/worker -n unknown-rider --timeout=180s
kubectl rollout status deployment/web -n unknown-rider --timeout=180s
```

If a rollout does not recover, stop repeated rollback attempts and escalate to the incident lead and application operator.

### Database or persistent-data incident

- Do not assume `php artisan migrate:rollback` restores deleted or transformed data.
- Identify the last known-good backup and have the data owner approve the recovery point and target.
- Restore into an isolated recovery environment first; verify integrity and application compatibility before any production restore.
- Record the restore point, validation results, approver, and any expected data loss. Never delete the only backup or persistent volume during triage.

## 5. Validation and closure

1. Confirm `/up` returns HTTP 200 and Prometheus reports `probe_success=1`.
2. Confirm app, worker, and web Deployments are ready and serving the expected image digests.
3. Run the relevant feature/security tests and a ZAP baseline scan against the recovered environment before declaring a release safe.
4. Monitor Loki and Prometheus alerts for at least 15 minutes after recovery.
5. The incident lead records impact, timeline, root cause, actions, data impact, and follow-up owners. Schedule a blameless review for SEV-1/SEV-2 incidents.

## 6. Operational limitations

- The local observability profile is a single-node demonstration setup, not a highly available production SIEM. Protect the host, configure persistent encrypted storage and retention to organizational requirements, and restrict access before production use.
- Loki currently stores local application log files and has 30-day local retention. Database audit logs remain in the application database; this runbook does not make that database tamper-proof.
- Local alert delivery uses the in-compose receiver; it is only a demo sink, not on-call escalation. Grafana's `admin` / `admin` fallback is for localhost demos only; set a unique password before any shared or production use.
- Image rollback does not roll back database schema or data. Use backward-compatible migrations and separately tested backups.
