# Peta Bukti Kontrol DevSecOps — Unknown Rider Web

**Dokumen pendukung tabel kontrol keamanan 2.2–5.3**

- **Tanggal:** 16 Desember 2026
- **Versi:** branch `fix/stride-hardening`, setelah sinkronisasi dengan `main`
- **Repository:** `ranggabayusss/DevSecOps`

Dokumen ini memetakan setiap baris kontrol pada tabel DevSecOps ke bukti nyata di dalam repository, beserta cara membuktikannya saat demo atau sidang. Status yang dipakai adalah kondisi riil repository, bukan target skor.

> **Catatan penting:** tabel pada gambar memberi skor 5 untuk semua baris. Berdasarkan pemeriksaan repository, tidak semua kontrol memiliki bukti sekuat itu. Beberapa kontrol baru berupa hardening manual, beberapa belum ada sama sekali. Gunakan status di dokumen ini agar klaim dapat dipertanggungjawabkan.

## Hasil verifikasi cepat

- **Test suite:** `php artisan test --compact` → **57 passed, 238 assertions**.
- **SCA PHP:** audit CI menghasilkan laporan; pemeriksaan lokal 16 Desember 2026 menemukan **44 advisory pada 9 paket**. Audit CI masih report-only.
- **Secret scanning:** Gitleaks berjalan pada push/PR, gagal jika mendeteksi secret, dan mengunggah SARIF ke GitHub Code Scanning.
- **Container scanning:** Trivy mem-build image aplikasi, memblokir temuan **CRITICAL** yang dapat diperbaiki, serta mengunggah laporan JSON.
- **Dokumentasi keamanan:** `docs/SECURITY_STRIDE.md` dan `DOKUMENTASI_REPO_STRIDE.md`.
- **IaC & Kubernetes (3.2):** `k8s/` + `docker/production/` + `.github/workflows/iac-security.yml`; verifikasi lokal 16 Desember 2026 — Checkov 3.4.15 `k8s/` 522 passed, 0 failed, 17 skipped terdokumentasi; Checkov `docker/production/` 210 passed, 0 failed; Trivy 0.77.0 config 0 misconfiguration (`LOW`–`CRITICAL`); kubeconform v0.8.0 25 resource valid; smoke test kind berhasil (`/up` 200, `/.env` 403, migrasi Completed).

## Legenda status

- **Terbukti:** kontrol terlihat jelas di kode/konfigurasi dan dapat diuji.
- **Sebagian:** kontrol ada, tetapi belum lengkap atau belum otomatis.
- **Belum:** tidak ditemukan implementasi yang memadai di repository.

## Ringkasan status

| No | Kontrol | Status riil | Bukti utama |
|---|---|---|---|
| 2.2 | SCA (Software Composition Analysis) | Sebagian | `composer.lock`, `package-lock.json`, `.github/workflows/dependency-audit.yml`; audit berjalan tetapi report-only |
| 2.3 | Secrets Management & Detection | Terbukti | `.env.example`, `.gitignore`, `.dockerignore`, Gitleaks di `.github/workflows/gitleaks.yml`, SARIF ke GitHub Code Scanning |
| 3.1 | Container Image Scanning | Terbukti | `.github/workflows/trivy.yml`; build image, Trivy gate CRITICAL, dan laporan JSON sebagai artifact |
| 3.2 | Infrastructure as Code Security & Hardening | Terbukti | `k8s/` (Kustomize: PSS restricted, non-root/read-only, NetworkPolicy, quota), `docker/production/`, `.github/workflows/iac-security.yml` (Checkov + Trivy config + kubeconform) |
| 3.3 | Network & Cloud Security | Sebagian | Segmentasi Docker, rate limit, security headers; belum ada WAF/firewall as code |
| 4.1 | Security Quality Gates & Fail-Fast | Sebagian | CI/test dan SonarCloud Quality Gate; Gitleaks dan Trivy CRITICAL menggagalkan job, sedangkan audit dependency masih report-only |
| 4.2 | DAST & Dynamic Testing Integration | Sebagian | `zap.yaml`, laporan ZAP, Postman; belum masuk CI |
| 4.3 | Pipeline Efficiency & Speed | Sebagian | Concurrency, cache, timeout; workflow masih duplikat |
| 5.1 | Centralized Logging & SIEM Integration | Sebagian | Audit trail aplikasi kuat; belum ada ELK/Wazuh/SIEM |
| 5.2 | Real-time Monitoring & Alerting | Belum | Hanya `/up` dan Docker healthcheck |
| 5.3 | Incident Response & Rollback | Belum | Hanya catatan backup; belum ada SOP/otomasi |

---

## 1. Fokus: 2.3 Secrets Management & Detection

Bagian ini menjawab pertanyaan utama: di mana kontrol 2.3 dapat dibuktikan, dan sejauh mana klaimnya didukung repository.

### 1.1 Di mana buktinya

| Lokasi | Isi | Makna |
|---|---|---|
| `.env.example:3, 7, 27–28, 33, 69` | `APP_KEY`, `CLOUDFLARE_TUNNEL_TOKEN`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `INITIAL_ADMIN_PASSWORD`, dan `AWS_SECRET_ACCESS_KEY` semuanya kosong. | Repository hanya menyimpan template, bukan kredensial asli. |
| `.gitignore:3–7, 27, 30–31` | `.env`, `.env.*`, `.env.backup`, `.env.production` diabaikan; `.env.example` tetap di-track. `storage/logs`, `database/backups`, dan `*.sql` juga diabaikan. | File rahasia dan artefak lokal tidak masuk Git. |
| `.dockerignore:5–6, 18–19, 23–31` | `.env`, `.env.*`, `.git`, `vendor`, `node_modules`, `storage/*.key`, `storage/logs/*`, `database/backups`, `docs`, `tests` dikecualikan. | Rahasia dan state lokal tidak ikut ke build context Docker. |
| `docker-compose.yml:35–36, 82` | Password MySQL wajib diisi melalui `${DB_PASSWORD:?...}` dan `${DB_ROOT_PASSWORD:?...}`; token Cloudflare melalui `${CLOUDFLARE_TUNNEL_TOKEN}`. | Secret diinjeksi saat runtime; tidak ada password default hardcoded. |
| `.github/workflows/sonar.yml:69` | `SONAR_TOKEN: ${{ secrets.SONAR_TOKEN }}` | Token CI disimpan di GitHub Actions Secrets, bukan di kode. |
| `.github/workflows/gitleaks.yml` | Gitleaks memindai histori Git pada push/PR dan mengunggah laporan SARIF. | Deteksi secret otomatis menjadi bagian workflow. |

### 1.2 Perlindungan tambahan

- **Session:** `config/session.php:50` mengenkripsi session; baris 172 membuat cookie `Secure` otomatis saat `APP_ENV=production`; baris 185 `HttpOnly`; baris 202 `SameSite=Lax`.
- **Akses HTTP:** `docker/nginx/default.conf:30–47` menolak dotfile, `.env`, `composer.*`, `.sql`, `.log`, dan folder internal. `tests/Feature/SecurityHeadersTest.php:80–95` menguji `/.env`, `/composer.json`, dan `/storage/logs/laravel.log` harus `404`.
- **Panduan operasional:** `README.md:16` dan `35` meminta password kuat, larangan commit `.env`, serta penggunaan user database least privilege.
- **Bukti tidak pernah commit `.env`:** `git log --all --oneline -- .env` tidak menghasilkan output; `git check-ignore -v .env` menunjukkan file diabaikan.

### 1.3 Yang belum ada

- **SCA belum menjadi gate:** workflow dependency audit melaporkan hasil Composer/npm sebagai artifact dan menggunakan `continue-on-error`; advisory belum memblokir pipeline.
- **Vault/K8s Secrets:** penyimpanan yang dipakai adalah `.env` lokal + environment variable + GitHub Actions Secrets. Jika rubrik mensyaratkan Vault/K8s Secrets, kontrol ini belum terpenuhi.
- **Artefak lama:** validasi Gitleaks berjalan pada histori repository dan perubahan baru, tetapi temuan/artefak lama tetap perlu ditinjau jika belum tercakup aturan scanner.

### 1.4 Cara membuktikan

```bash
git check-ignore -v .env
git log --all --oneline -- .env
git grep -nE "AKIA[0-9A-Z]{16}|ghp_[A-Za-z0-9]{20,}|-----BEGIN (RSA|OPENSSH) PRIVATE KEY-----" -- .
docker compose config --quiet
```

Jangan mencetak isi `.env` saat demo. Cukup tunjukkan bahwa file tersebut di-ignore, bahwa contoh konfigurasi kosong, dan bahwa Docker Compose mewajibkan secret dari environment. Untuk deteksi, tunjukkan job Gitleaks dan laporan SARIF di GitHub Code Scanning.

### 1.5 Kalimat siap pakai untuk laporan

> “Kredensial tidak disimpan di repository. `.env.example` hanya berisi placeholder kosong; `.env` diabaikan Git dan Docker build context; Docker Compose mewajibkan password DB/token melalui environment; token CI disimpan di GitHub Actions Secrets. Gitleaks memindai histori dan perubahan pada push/PR serta mengunggah SARIF ke GitHub Code Scanning.”

### 1.6 Verdict

Pencegahan dan deteksi secret otomatis sudah diterapkan. Penyimpanan terpusat seperti Vault belum ada, sehingga klaim sebaiknya dibatasi pada kontrol yang benar-benar tersedia.

---

## 2. Peta Bukti per Poin

### 2.2 SCA (Software Composition Analysis)

**Bukti di repository:**

- **Lockfile:** `composer.lock` dan `package-lock.json` di-commit sehingga versi dependency terkunci.
- **Manifest:** `composer.json:8–22` dan `package.json:5–14` memuat daftar dependency.
- **CI install:** `.github/workflows/ci.yml:35–54` menjalankan `composer install`, `npm ci`, build, dan test; `.github/workflows/dependency-audit.yml` menjalankan Composer/npm audit.
- **Caching:** `laravel-ci.yml:35–36` memakai `ramsey/composer-install` untuk instalasi Composer.

**Implementasi saat ini dan gap:**

- `.github/workflows/dependency-audit.yml` menjalankan `composer audit --locked` dan `npm audit` saat push/PR serta mingguan, lalu mengunggah laporan sebagai artifact.
- Langkah audit menggunakan `continue-on-error: true`, sehingga hasilnya informatif dan belum menjadi gate yang memblokir merge.
- Tidak ada Dependabot/Renovate.

**Cara membuktikan:**

- Audit PHP: `composer audit`.
- Audit JS: `npm audit --audit-level=high`.
- Pemeriksaan lokal 16 Desember 2026: `composer audit` melaporkan 44 advisory pada 9 paket. Hasil lengkap terbaru harus dilihat pada artifact `dependency-audit-reports`; jumlah advisory dapat berubah.

> **Catatan:** audit sudah diotomatisasi, tetapi belum menjadi quality gate. Review artifact dan update dependency terdampak tetap diperlukan.

**Status dan gap:** Sebagian. Lockfile dan instalasi reproducible sudah ada, tetapi audit dependency belum menjadi gate otomatis.

---

### 3.1 Container Image Scanning

**Bukti di repository:**

- `Dockerfile` membangun image aplikasi PHP 8.3-FPM; job image scan melakukan build dari Dockerfile ini.
- Image Compose: `nginx:alpine` (baris 3), `mysql:8.0` (baris 29), `redis:7-alpine` (baris 48), `cloudflare/cloudflared:latest` (baris 78).
- `.dockerignore` mengecualikan `.env`, `.git`, `vendor`, `node_modules`, `storage`, dan `database/backups`.

**Implementasi saat ini:**

- `.github/workflows/trivy.yml` menjalankan `docker build`, memindai vulnerability OS dan library memakai Trivy, menggagalkan job untuk temuan CRITICAL yang dapat diperbaiki, dan mengunggah laporan JSON. Action Trivy, checkout, dan upload-artifact pada workflow ini dipin ke full commit SHA.
- Scan berjalan pada push, pull request, dan manual dispatch. Image tidak di-push ke registry oleh workflow ini.
- Job Trivy di `main` pada 14 Desember 2026 selesai dengan status sukses setelah update base image.
- Image layanan yang dipakai Compose tetap perlu dipantau; `cloudflared:latest` masih memakai tag floating.

**Cara membuktikan:**

- Build: `docker build -t unknown-rider:local .`
- Scan manual: `docker scout cves unknown-rider:local` atau `trivy image --severity HIGH,CRITICAL unknown-rider:local`.

**Status dan gap:** Scanning otomatis sudah berjalan. Scope gate saat ini hanya severity CRITICAL dan vulnerability yang memiliki perbaikan; severity lain tetap tersedia di laporan JSON.

---

### 3.2 Infrastructure as Code Security & Hardening

**Bukti di repository:**

- **Manifest Kubernetes:** `k8s/` (Kustomize) berisi `namespace.yaml` (Pod Security Admission `restricted`), `app-deployment.yaml` dan `web-deployment.yaml` (2 replika, rolling update `maxUnavailable: 0`, topology spread), `worker-deployment.yaml`, `migrate-job.yaml`, `scheduler-cronjob.yaml`, `mysql-statefulset.yaml`, `ingress.yaml` (TLS redirect, batas body, rate limit), `networkpolicies.yaml` (default-deny ingress/egress, allow DNS, web→app:9000, app/worker/migration/scheduler→db:3306), `quota.yaml` (`ResourceQuota` + `LimitRange`), `pdb.yaml`, `hpa.yaml`, dan `serviceaccount.yaml` (`automountServiceAccountToken: false`).
- **Hardening pod/container:** seluruh container berjalan non-root dengan UID di atas 10000 (10001 app/worker/migration/scheduler, 10002 web, 10003 db), `allowPrivilegeEscalation: false`, `readOnlyRootFilesystem: true`, `capabilities.drop: [ALL]`, `seccompProfile: RuntimeDefault`, resource request/limit, probe startup/readiness/liveness, serta volume `emptyDir` ber-`sizeLimit` untuk path yang perlu ditulis.
- **Image produksi:** `docker/production/app.Dockerfile` (multi-stage, `package:discover` saat build, `USER www-data`) dan `docker/production/web.Dockerfile` (`nginxinc/nginx-unprivileged`, `USER 101`, konfigurasi `docker/production/nginx.conf` dengan header keamanan dan rate limit yang sama).
- **Static analysis IaC:** `.github/workflows/iac-security.yml` menjalankan `kubectl kustomize`, kubeconform v0.8.0 (validasi skema), Checkov 3.4.15 (`--framework kubernetes` dan `--framework dockerfile`), serta Trivy 0.77.0 mode `config` untuk `k8s/` dan `docker/production/`; exit code non-nol menggagalkan job, SARIF diunggah ke GitHub Code Scanning, dan laporan disimpan sebagai artifact `iac-security-reports`.
- **Secret:** tidak ada manifest Secret di Git; `unknown-rider-secrets` dibuat di luar repo (`kubectl create secret ...`) dan hanya direferensikan melalui `secretKeyRef`.

**Hasil verifikasi lokal 16 Desember 2026:**

- `kubectl kustomize k8s` berhasil (25 resource, 1.188 baris).
- kubeconform v0.8.0 `-strict`: 25 resource valid, 0 invalid.
- Checkov 3.4.15 pada `k8s/`: **522 passed, 0 failed, 17 skipped**. Seluruh skip adalah anotasi terdokumentasi pada resource: `CKV_K8S_15` (imagePullPolicy `IfNotPresent` untuk image yang dimuat lokal), `CKV_K8S_35` (Laravel membaca konfigurasi dari environment variable; nilai Secret berasal dari luar Git), dan `CKV_K8S_43` (promosi digest saat rilis produksi).
- Checkov 3.4.15 pada `docker/production/`: **210 passed, 0 failed**.
- Trivy 0.77.0 config (`LOW,MEDIUM,HIGH,CRITICAL`): **0 misconfiguration** pada `k8s/` dan **0** pada `docker/production/`.
- Smoke test kind: pod `app` (2), `web` (2), `worker`, dan `db` Running; Job `unknown-rider-migrate` Completed; CronJob scheduler Completed; `GET /up` → 200 dengan security headers, `GET /` → 302, `GET /.env` → 403.

**Cara membuktikan:**

```bash
# Render dan validasi skema
mkdir -p build/iac
kubectl kustomize k8s > build/iac/rendered.yaml
docker run --rm -v "$PWD:/repo" ghcr.io/yannh/kubeconform:v0.8.0 -strict -summary /repo/build/iac/rendered.yaml

# Static analysis (gate CI)
docker run --rm -v "$PWD:/repo" bridgecrew/checkov:3.4.15 -d /repo/k8s --framework kubernetes --compact
docker run --rm -v "$PWD:/repo" bridgecrew/checkov:3.4.15 -d /repo/docker/production --framework dockerfile --compact
docker run --rm -v "$PWD:/repo" aquasec/trivy:0.77.0 config --quiet --severity LOW,MEDIUM,HIGH,CRITICAL --exit-code 1 /repo/k8s
docker run --rm -v "$PWD:/repo" aquasec/trivy:0.77.0 config --quiet --severity LOW,MEDIUM,HIGH,CRITICAL --exit-code 1 /repo/docker/production

# Bukti CI
# Buka tab Actions → workflow "IaC Security Scan" dan artifact iac-security-reports.
```

**Status dan gap:** Terbukti untuk kontrol 3.2: manifest Kubernetes dan Dockerfile produksi sudah menjadi IaC yang diuji otomatis oleh Checkov, Trivy config, dan kubeconform. Workflow CI perlu dipastikan hijau pada run pertama setelah push. Gap tersisa: manifest masih memakai tag rilis (belum digest registry), HPA membutuhkan metrics-server, NetworkPolicy membutuhkan CNI yang menegakkan kebijakan, dan MySQL StatefulSet hanya untuk demo (produksi sebaiknya database terkelola). Hardening manual lama (`Dockerfile`, `docker/nginx/default.conf`, `docker-compose.yml`, `public/.htaccess`) tetap dipertahankan.

---

### 3.3 Network & Cloud Security

**Bukti di repository:**

- **Segmentasi:** `docker-compose.yml:3–13` web di `app_network` dengan port `127.0.0.1:8000`; baris 29–45 MySQL tanpa `ports`; baris 48–57 Redis internal; baris 78–86 Cloudflare Tunnel opsional.
- **Rate limit:** `docker/nginx/default.conf:1` menetapkan `10r/s` per IP; baris 49 dan 54 menerapkan `limit_req`.
- **Header dan path:** `docker/nginx/default.conf:10, 19–26, 28–47`.
- **Rate limiter aplikasi:** `app/Providers/AppServiceProvider.php:20–80` mencakup login, registrasi, RSVP, export, admin actions, dan API.
- **Least privilege:** `app/Http/Middleware/CheckRole.php`, `app/Policies/EventPolicy.php:25–38`, dan `app/Http/Controllers/Admin/UserController.php:57–63`.
- **Trusted proxy:** `bootstrap/app.php:17`.

**Yang belum ada:**

- Tidak ada firewall/iptables/security group as code.
- Tidak ada WAF, load balancer, Suricata, atau Snort.
- `trustProxies(at: '*')` masih terlalu luas; sebaiknya dibatasi ke proxy tepercaya.
- Cloudflare Tunnel ada, tetapi konfigurasi edge/WAF tidak ada di repository.

**Cara membuktikan:**

- Topologi: `docker compose ps`.
- Header: `curl -I http://127.0.0.1:8000`.
- Test RBAC: `php artisan test --compact --filter=StrideSecurityTest` dan `--filter=SecurityHeadersTest`.
- Rate limit: kirim 60 request paralel ke `/up`; `docs/SECURITY_STRIDE.md:51` mencatat **22×200 dan 38×429**.

**Status dan gap:** Segmentasi jaringan dan rate limiting kuat; firewall/WAF/network policy belum.

---

### 4.1 Security Quality Gates & Fail-Fast

**Bukti di repository:**

- `.github/workflows/ci.yml:3–54` memicu install, build, dan `php artisan test` pada push/PR.
- `.github/workflows/laravel-ci.yml:3–59` juga menjalankan test.
- `.github/workflows/sonar.yml:61–74` menjalankan test dengan coverage lalu SonarQube Cloud scan.
- Security tests: `PasswordResetControllerTest`, `EmailVerificationControllerTest`, `StrideSecurityTest`, `SecurityHeadersTest`, `EventMembershipTest`, `SpreadsheetValueSanitizerTest`, dan `StrideGapMitigationTest`.
- Hasil verifikasi: `php artisan test --compact` → **57 passed, 238 assertions**.
- `.github/workflows/gitleaks.yml` menggagalkan job jika secret terdeteksi dan mengunggah SARIF.
- `.github/workflows/trivy.yml` menggagalkan job untuk vulnerability CRITICAL yang dapat diperbaiki.
- SonarCloud memberi status Quality Gate pada pull request. Composer/npm audit masih report-only (`continue-on-error`).

**Implementasi saat ini dan gap:**

- Audit dependency belum menjadi gate karena langkah audit memakai `continue-on-error`.
- Trivy saat ini hanya memblokir temuan CRITICAL yang dapat diperbaiki; kategori/severity lain dilaporkan sebagai artifact.

**Cara membuktikan:**

- Demo gate: buka tab **Actions** di GitHub; workflow merah jika test gagal.
- Dashboard: tunjukkan SonarCloud dan `sonar-project.properties`.
- Bukti gap: tunjukkan `continue-on-error` pada langkah audit dependency dan scope severity pada workflow Trivy.

**Status dan gap:** Test dan beberapa security gate sudah ada; audit dependency belum memblokir pipeline dan Trivy hanya memblokir temuan CRITICAL yang dapat diperbaiki.

---

### 4.2 DAST & Dynamic Testing Integration

**Bukti di repository:**

- `docs/security/zap.yaml:5–6` target `http://host.docker.internal:8000`; baris 14–21 spider + passive scan; baris 30 dan 37 output HTML/JSON.
- `docs/SECURITY_STRIDE.md:45–51` mencatat ZAP 2.17.0 menghasilkan **0 temuan High/Medium**; sisa 2 Low + 2 Informational; rate limit 22×200 / 38×429.
- `docs/security/zap-report.html` dan `.json` ada secara lokal, tetapi di-ignore Git (`.gitignore:41–45`).
- `postman/collections/Unknown Rider — STRIDE Security Tests/` berisi pengujian 401/403, rate limit 429, security headers, dan akses `.env`.

**Yang belum ada:**

- Tidak ada job ZAP di GitHub Actions.
- Tidak ada konfigurasi Burp Suite.
- Hasil scan tidak di-commit, jadi tidak bisa direproduksi hanya dari repository.

**Cara membuktikan:**

- Tunjukkan `docs/security/zap.yaml` dan `docs/security/zap-report.html`.
- Jalankan koleksi Postman STRIDE dan tunjukkan response 401/403/429.
- DAST manual: jalankan ZAP terhadap aplikasi yang sedang hidup.

**Status dan gap:** DAST manual sudah ada buktinya; integrasi ke pipeline belum.

---

### 4.3 Pipeline Efficiency & Speed

**Bukti di repository:**

- Workflow CI, Laravel CI, Sonar, Gitleaks, Dependency Audit, dan Trivy memiliki concurrency/timeout yang sesuai.
- `ci.yml:41–45` memakai cache npm; `laravel-ci.yml:35–36` memakai `ramsey/composer-install`.
- Beberapa action di-pin by SHA di `laravel-ci.yml` dan `sonar.yml`.

**Yang membuat pipeline kurang efisien:**

- `ci.yml` dan `laravel-ci.yml` sama-sama menjalankan test/build pada push/PR; `sonar.yml` mengulang install dan test untuk coverage.
- Gitleaks, Dependency Audit, dan Trivy menambah job terpisah pada event yang sama.
- Tidak ada artifact sharing antar-job.
- Tidak ada GitLab CI/CD analytics; ini GitHub Actions.

**Cara membuktikan:**

- Durasi: buka Actions run history dan bandingkan durasi.
- Trigger: tunjukkan `ci.yml` dan `laravel-ci.yml` memiliki trigger yang sama.
- Optimasi: tunjukkan `concurrency` dan cache sebagai bukti yang sudah ada.

**Status dan gap:** Ada optimasi dasar, tetapi belum efisien tanpa bottleneck karena duplikasi workflow.

---

### 5.1 Centralized Logging & SIEM Integration

**Bukti di repository:**

- `app/Support/ActivityLogger.php:14–25` mencatat `user_id`, `activity`, `description`, `ip_address`, dan `user_agent`.
- `app/Models/ActivityLog.php:20–28` menolak `update` dan `delete` melalui model.
- `database/migrations/2026_11_16_200002_add_audit_request_context.php:12–15` menambahkan `ip_address`, `user_agent`, dan index.
- `app/Http/Controllers/AdminController.php:64–81`; `routes/web.php:171–172`; `resources/views/admin/audit-logs.blade.php`.
- `routes/console.php:11` menjalankan `activity-logs:prune --days=90` setiap hari.
- `config/logging.php:21, 68–72`; `.env.example:17–20` (`LOG_CHANNEL=stack`, `LOG_STACK=daily`, `LOG_LEVEL=warning`).
- Test: `StrideSecurityTest.php:178` dan `StrideGapMitigationTest.php:68`.

**Yang belum ada:**

- Tidak ada ELK, Grafana Loki, Wazuh, atau SIEM.
- Log Laravel hanya file lokal; audit log hanya database aplikasi.
- `docs/SECURITY_STRIDE.md:88` mengakui log belum tahan manipulasi di level database dan menyarankan SIEM append-only.

**Cara membuktikan:**

- Audit UI: login gagal beberapa kali, lalu buka `/admin/audit-logs` sebagai admin.
- File log: cek `storage/logs/laravel.log`.
- Retensi: jalankan `php artisan activity-logs:prune --days=90`.
- Bukti gap: tunjukkan tidak ada folder/config ELK/Wazuh di repository.

**Status dan gap:** Audit trail aplikasi kuat; **centralized logging/SIEM belum ada**. Ini dua hal berbeda.

---

### 5.2 Real-time Monitoring & Alerting

**Bukti di repository:**

- `bootstrap/app.php:14` menyediakan `/up`.
- `docker-compose.yml:39–43` healthcheck MySQL.
- `docker-compose.yml:51–55` healthcheck Redis.

**Yang belum ada:**

- Tidak ada Prometheus, Grafana, alert rules, atau Sentry.
- Tidak ada metrik serangan real-time, notifikasi, atau eskalasi.
- `docs/SECURITY_STRIDE.md:86` hanya menyarankan monitoring, belum mengimplementasikan.

**Cara membuktikan:**

- Health: `curl http://127.0.0.1:8000/up`.
- Container: `docker compose ps`.

**Status dan gap:** Belum diterapkan. Healthcheck bukan real-time monitoring.

---

### 5.3 Incident Response & Rollback

**Bukti di repository:**

- `README.md:20` meminta backup database sebelum migration.
- `README.md:35` meminta user DB least privilege dan larangan hapus volume sebelum backup.
- `docs/SECURITY_STRIDE.md:26` menjelaskan rollback migration tidak mengembalikan data GPS yang sudah dihapus.
- `docs/SECURITY_STRIDE.md:86` menyarankan backup dan monitoring.

**Yang belum ada:**

- Tidak ada SOP/runbook incident response.
- Tidak ada prosedur eskalasi, kontak, atau latihan incident.
- Tidak ada automated rollback, blue-green, canary, atau versioned image deployment.
- `migrate:rollback` bukan “incident rollback” untuk aplikasi produksi.

**Cara membuktikan:**

- Bukti gap: tunjukkan tidak ada file `RUNBOOK`, `INCIDENT`, atau `SOP` di repository.
- Catatan manual: tunjukkan `README.md:20` dan `35`.
- Framework: `php artisan migrate:status` atau `php artisan migrate:rollback --pretend` hanya membuktikan kemampuan framework.

**Status dan gap:** Belum diterapkan sebagai kontrol DevSecOps.

---

## 3. Mapping ke Laporan

| Poin | Tempat di laporan | Cara menempatkan bukti |
|---|---|---|
| 2.3 Secrets | Bab 3.1 (Information Disclosure) | Lampirkan `.env.example`, `.gitignore`, `.dockerignore`, `docker-compose.yml`. |
| 2.2 SCA | Bab 3.1/3.2 | Tulis sebagai audit dependency manual atau tambahkan `composer audit` sebagai bukti. |
| 3.1, 3.2, 3.3 | Bab 2.1.3 (Arsitektur Deployment) dan 3.1 (Kontrol Keamanan) | Tunjukkan `Dockerfile`, `nginx/default.conf`, `docker-compose.yml`, `k8s/`, dan `docker/production/`. |
| 4.1, 4.3 | Bab 2.1.4 (CI/CD Pipeline) dan 3.2 (Pengujian Otomatis) | Tunjukkan workflow GitHub Actions (termasuk `iac-security.yml`) dan hasil test. |
| 4.2 DAST | Bab 3.3 (ZAP) dan 3.4 (Postman) | Tunjukkan `zap.yaml`, `zap-report.html`, dan koleksi Postman. |
| 5.1 Logging | Bab 3.1 (Repudiation) dan 3.2 | Tunjukkan `ActivityLogger`, `ActivityLog`, dan Audit UI. |
| 5.2, 5.3 | Bab 4.2 (Saran Pengembangan Lanjutan) | Belum ada implementasi; jangan diklaim sebagai bukti. |

---

## 4. Prioritas Perbaikan

1. **Tindak lanjuti advisory dependency:** review artifact Composer/npm dan perbarui paket terdampak; setelah aman, ubah audit dari report-only menjadi gate.
2. **Pertahankan secret/image scanning:** Gitleaks dan Trivy sudah berjalan; review temuan dan artifact setiap run.
3. **Perluas cakupan gate Trivy** jika kebijakan proyek menghendaki severity HIGH selain CRITICAL.
4. **Pertimbangkan integrasi ZAP baseline ke CI** agar pengujian DAST dapat direproduksi pada setiap perubahan.
5. **Tambahkan monitoring/SIEM atau batasi klaim skor 5.2/5.1:** jangan klaim 5 tanpa implementasi.
6. **Buat runbook incident response + rollback:** lengkapi 5.3 dengan SOP, kontak, dan latihan.
7. **Verifikasi workflow IaC Kubernetes:** pastikan `.github/workflows/iac-security.yml` hijau setelah push dan lampirkan artifact `iac-security-reports`; pin digest image untuk promosi produksi.

---

## Lampiran: Perintah Verifikasi

```bash
# SCA
composer audit
npm audit --audit-level=high

# Secrets
git check-ignore -v .env
git log --all --oneline -- .env
git grep -nE "AKIA[0-9A-Z]{16}|ghp_[A-Za-z0-9]{20,}|-----BEGIN (RSA|OPENSSH) PRIVATE KEY-----" -- .
docker compose config --quiet

# Test dan kualitas
php artisan test --compact
php artisan test --compact --filter=StrideSecurityTest
php artisan test --compact --filter=SecurityHeadersTest

# Container image security scan (dijalankan oleh GitHub Actions)
docker build -t unknown-rider:local -f Dockerfile .
trivy image --ignore-unfixed --vuln-type os,library --severity CRITICAL unknown-rider:local

# Infrastructure
docker compose ps
docker compose exec web nginx -t
curl -I http://127.0.0.1:8000
curl http://127.0.0.1:8000/up

# Audit log
php artisan activity-logs:prune --days=90
php artisan migrate:status
```

> Jangan menampilkan isi `.env` atau kredensial asli saat demo. Gunakan screenshot yang sudah disensor.
