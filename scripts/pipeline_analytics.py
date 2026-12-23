#!/usr/bin/env python3
"""Generate a pipeline efficiency report from GitHub Actions runs.

This is the GitHub Actions equivalent of GitLab CI/CD Analytics: it reports
pipeline duration, job duration, success rate, and key step durations so the
team can prove that security scanning stays fast and does not bottleneck CI.
"""

from __future__ import annotations

import json
import os
import sys
import urllib.error
import urllib.request
from datetime import datetime
from pathlib import Path

API = "https://api.github.com"
TOKEN = os.environ.get("GITHUB_TOKEN") or os.environ.get("GH_TOKEN")
REPO = os.environ.get("GITHUB_REPOSITORY", "ranggabayusss/DevSecOps")
MAX_RUNS = int(os.environ.get("MAX_RUNS_PER_WORKFLOW", "5"))
OUTPUT_DIR = Path(os.environ.get("ANALYTICS_OUTPUT_DIR", "build/analytics"))

TARGET_WORKFLOWS = [
    "Container Image Security Scan",
    "Trivy Demo - Clean Image",
    "CI",
    "Laravel CI",
    "SonarQube Cloud",
    "Dependency Audit",
    "Gitleaks Secret Scan",
]

# Key steps shown for the container scan workflow so the demo can compare
# build, scan, and push timings without reading raw logs.
KEY_STEPS = [
    "Build application image",
    "Scan image with Trivy",
    "Print Trivy findings summary",
    "Push application image",
]


def api(path: str):
    if not TOKEN:
        raise RuntimeError("GITHUB_TOKEN or GH_TOKEN is required")
    request = urllib.request.Request(
        f"{API}{path}",
        headers={
            "Authorization": f"Bearer {TOKEN}",
            "Accept": "application/vnd.github+json",
            "X-GitHub-Api-Version": "2022-11-28",
            "User-Agent": "pipeline-analytics-demo",
        },
    )
    try:
        with urllib.request.urlopen(request, timeout=30) as response:
            return json.load(response)
    except urllib.error.HTTPError as error:
        body = error.read().decode("utf-8", errors="replace")
        raise RuntimeError(f"GitHub API {error.code} for {path}: {body}") from error


def parse_time(value: str | None) -> datetime | None:
    if not value:
        return None
    return datetime.fromisoformat(value.replace("Z", "+00:00"))


def duration_seconds(start: str | None, end: str | None) -> float | None:
    start_dt = parse_time(start)
    end_dt = parse_time(end)
    if not start_dt or not end_dt:
        return None
    return max((end_dt - start_dt).total_seconds(), 0.0)


def format_duration(seconds: float | None) -> str:
    if seconds is None:
        return "-"
    total = int(round(seconds))
    minutes, secs = divmod(total, 60)
    return f"{minutes}m {secs:02d}s" if minutes else f"{secs}s"


def collect_jobs(run_id: int) -> list[dict]:
    jobs = api(f"/repos/{REPO}/actions/runs/{run_id}/jobs?per_page=100").get("jobs", [])
    collected = []
    for job in jobs:
        steps = []
        for step in job.get("steps", []):
            steps.append(
                {
                    "name": step.get("name", ""),
                    "conclusion": step.get("conclusion"),
                    "duration_sec": duration_seconds(
                        step.get("started_at"), step.get("completed_at")
                    ),
                }
            )
        collected.append(
            {
                "name": job.get("name", ""),
                "conclusion": job.get("conclusion"),
                "duration_sec": duration_seconds(
                    job.get("started_at"), job.get("completed_at")
                ),
                "steps": steps,
            }
        )
    return collected


def find_step_duration(jobs: list[dict], step_name: str) -> float | None:
    for job in jobs:
        for step in job.get("steps", []):
            if step.get("name") == step_name and step.get("duration_sec") is not None:
                return step["duration_sec"]
    return None


def fetch_workflow_runs(workflow_name: str) -> list[dict]:
    workflows = api(f"/repos/{REPO}/actions/workflows?per_page=100").get("workflows", [])
    workflow = next(
        (item for item in workflows if item.get("name") == workflow_name), None
    )
    if workflow is None:
        print(f"[skip] Workflow not found: {workflow_name}", file=sys.stderr)
        return []

    runs = api(
        f"/repos/{REPO}/actions/workflows/{workflow['id']}/runs"
        f"?status=completed&per_page={MAX_RUNS}"
    ).get("workflow_runs", [])

    collected = []
    for run in runs:
        jobs = collect_jobs(run["id"])
        total_sec = duration_seconds(
            run.get("run_started_at") or run.get("created_at"),
            run.get("updated_at"),
        )
        collected.append(
            {
                "id": run["id"],
                "title": run.get("display_title", ""),
                "event": run.get("event", ""),
                "branch": run.get("head_branch", ""),
                "conclusion": run.get("conclusion", ""),
                "created_at": run.get("created_at"),
                "duration_sec": total_sec,
                "html_url": run.get("html_url", ""),
                "jobs": jobs,
                "key_steps": {
                    name: find_step_duration(jobs, name) for name in KEY_STEPS
                },
            }
        )
    return collected


def summarize(runs: list[dict]) -> dict:
    durations = [run["duration_sec"] for run in runs if run["duration_sec"] is not None]
    successes = sum(1 for run in runs if run["conclusion"] == "success")
    return {
        "runs_analyzed": len(runs),
        "success_rate_pct": round((successes / len(runs)) * 100, 1) if runs else None,
        "avg_duration_sec": round(sum(durations) / len(durations), 1) if durations else None,
        "min_duration_sec": round(min(durations), 1) if durations else None,
        "max_duration_sec": round(max(durations), 1) if durations else None,
        "latest_duration_sec": runs[0]["duration_sec"] if runs else None,
    }


def build_markdown(payload: dict) -> str:
    lines = [
        "# Pipeline Efficiency Analytics (GitHub Actions)",
        "",
        f"Repository: `{payload['repo']}`  ",
        f"Generated: `{payload['generated_at']}`  ",
        f"Runs analyzed per workflow: `{payload['max_runs_per_workflow']}`",
        "",
        "> Padanan GitHub Actions untuk GitLab CI/CD Analytics: pipeline duration, "
        "job duration, success rate, dan durasi step kunci.",
        "",
        "## Ringkasan per workflow",
        "",
        "| Workflow | Run dianalisis | Success rate | Rata-rata durasi | Tercepat | Terlama | Terbaru |",
        "|---|---:|---:|---:|---:|---:|---:|",
    ]
    for item in payload["workflows"]:
        summary = item["summary"]
        lines.append(
            "| {name} | {runs} | {rate} | {avg} | {minv} | {maxv} | {latest} |".format(
                name=item["name"],
                runs=summary["runs_analyzed"],
                rate=(
                    f"{summary['success_rate_pct']}%"
                    if summary["success_rate_pct"] is not None
                    else "-"
                ),
                avg=format_duration(summary["avg_duration_sec"]),
                minv=format_duration(summary["min_duration_sec"]),
                maxv=format_duration(summary["max_duration_sec"]),
                latest=format_duration(summary["latest_duration_sec"]),
            )
        )

    scan = next(
        (
            item
            for item in payload["workflows"]
            if item["name"] == "Container Image Security Scan"
        ),
        None,
    )
    if scan and scan["runs"]:
        lines.extend(
            [
                "",
                "## Detail Container Image Security Scan (build vs scan vs push)",
                "",
                "| Run | Event | Branch | Hasil | Total | Build image | Scan Trivy | Push image |",
                "|---|---|---|---|---:|---:|---:|---:|",
            ]
        )
        for run in scan["runs"]:
            steps = run.get("key_steps", {})
            lines.append(
                "| [{id}]({url}) | {event} | {branch} | {conclusion} | {total} | {build} | {scan} | {push} |".format(
                    id=run["id"],
                    url=run["html_url"],
                    event=run["event"],
                    branch=run["branch"],
                    conclusion=run["conclusion"],
                    total=format_duration(run["duration_sec"]),
                    build=format_duration(steps.get("Build application image")),
                    scan=format_duration(steps.get("Scan image with Trivy")),
                    push=format_duration(steps.get("Push application image")),
                )
            )

        if len(scan["runs"]) >= 2:
            latest, previous = scan["runs"][0], scan["runs"][1]
            delta = None
            if (
                latest["duration_sec"] is not None
                and previous["duration_sec"] is not None
            ):
                delta = latest["duration_sec"] - previous["duration_sec"]
            lines.extend(
                [
                    "",
                    "### Perbandingan run terbaru vs sebelumnya",
                    "",
                    f"- Run terbaru: `{format_duration(latest['duration_sec'])}`",
                    f"- Run sebelumnya: `{format_duration(previous['duration_sec'])}`",
                    f"- Selisih: `{format_duration(abs(delta)) if delta is not None else '-'}`"
                    + (
                        f" ({'lebih cepat' if delta is not None and delta < 0 else 'lebih lambat'})"
                        if delta is not None and delta != 0
                        else ""
                    ),
                    "",
                ]
            )

    lines.extend(
        [
            "## Catatan efisiensi",
            "",
            "- Satu kali scan Trivy (JSON) dipakai untuk quality gate sekaligus laporan.",
            "- Build Docker memakai cache GitHub Actions (`cache-from/to: type=gha`).",
            "- Database kerentanan Trivy di-cache (`cache: true`).",
            "- Semua workflow memakai `concurrency: cancel-in-progress` dan `timeout-minutes`.",
            "- Jalankan workflow ini lagi setelah beberapa run untuk melihat tren durasi.",
            "",
        ]
    )
    return "\n".join(lines)


def main() -> int:
    if not TOKEN:
        print("Missing GITHUB_TOKEN/GH_TOKEN", file=sys.stderr)
        return 1

    workflows_data = []
    for name in TARGET_WORKFLOWS:
        try:
            runs = fetch_workflow_runs(name)
        except RuntimeError as error:
            print(f"[warn] {name}: {error}", file=sys.stderr)
            runs = []
        workflows_data.append(
            {
                "name": name,
                "summary": summarize(runs),
                "runs": runs,
            }
        )

    payload = {
        "repo": REPO,
        "generated_at": datetime.now().astimezone().isoformat(timespec="seconds"),
        "max_runs_per_workflow": MAX_RUNS,
        "workflows": workflows_data,
    }

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    (OUTPUT_DIR / "pipeline-analytics.json").write_text(
        json.dumps(payload, indent=2), encoding="utf-8"
    )
    markdown = build_markdown(payload)
    (OUTPUT_DIR / "pipeline-analytics.md").write_text(markdown, encoding="utf-8")
    print(markdown)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
