# Peta Bukti Kontrol DevSecOps — Unknown Rider Web

**Dokumen pendukung tabel kontrol keamanan 2.2–5.3**

- **Tanggal pembaruan:** 23 Desember 2026
- **Versi:** branch `fix/stride-hardening`; image Kubescape diperbaiki ke CLI yang benar. Scan lokal CIS berhasil, artifact CI dari run baru masih menunggu verifikasi.
- **Repository:** `ranggabayusss/DevSecOps`

Dokumen ini memetakan setiap baris kontrol pada tabel DevSecOps ke bukti nyata di dalam repository, beserta cara membuktikannya saat demo atau sidang. Status yang dipakai adalah kondisi riil repository, bukan target skor.

> **Catatan penting:** skor 5 pada gambar adalah target rubrik, bukan hasil yang otomatis terbukti. Bukti lokal ZAP dan stack observability sudah diuji; laporan CI setelah perbaikan, event log di Loki, webhook eksternal, dan latihan rollback non-production masih perlu diverifikasi sebelum skor diklaim.

## Estimasi terhadap rubrik setelah bukti diverifikasi

| Poin | Target yang mungkin dipertahankan | Bukti yang harus ditunjukkan | Batas saat ini |
|---|---:|---|---|
| 3.2 | 2–3/5 | Checkov/Trivy/kubeconform dan laporan Kubescape CIS; verifikasi run CI terbaru | Hasil lokal 79,29%, tetapi masih ada 2 kontrol gagal dan 5 perlu tinjauan manual; tidak memakai Terraform/Ansible |
| 3.3 | 3/5 | Segmentasi Compose, Kubernetes NetworkPolicy, rate limit dan uji enforcement | Firewall cloud/WAF/IDS tidak disediakan |
| 4.2 | 3/5 | Run ZAP CI hijau, laporan artifact, scan sebelum merge/rilis | Baseline unauthenticated, bukan staging/active scan |
| 5.1 | 3/5 | Event aplikasi muncul di Loki melalui Alloy | Local single-node; bukan SIEM/HA/tamper-proof |
| 5.2 | 3/5 | Prometheus health alert dan Loki security alert diterima receiver lokal | Local demo sink tersedia; on-call/external webhook dan threshold produksi belum diuji |
| 5.3 | 3/5 | SOP, tabletop, dan script rollback berhasil pada non-production | Tidak memulihkan data/schema dan belum diuji pada cluster |

Angka di atas adalah **target penilaian konservatif setelah bukti berjalan**, bukan klaim nilai resmi. Tidak ada dasar yang cukup untuk menjanjikan nilai 4 sebelum hasil scan, alert, dan rollback diuji. Minta penilai mengonfirmasi apakah Kustomize diterima untuk IaC dan apakah bukti local/demo diterima untuk poin operasional.

## Hasil verifikasi cepat

- **Test suite:** `php artisan test --compact` setelah perubahan logging → **58 passed, 241 assertions** (22 Desember 2026).
- **SCA PHP:** audit CI menghasilkan laporan; pemeriksaan lokal 16 Desember 2026 menemukan **44 advisory pada 9 paket**. Audit CI masih report-only.
- **Secret scanning:** Gitleaks berjalan pada push/PR, gagal jika mendeteksi secret, dan mengunggah SARIF ke GitHub Code Scanning.
- **Container scanning:** Trivy mem-build image aplikasi, memblokir temuan **CRITICAL** yang dapat diperbaiki, serta mengunggah laporan JSON.
- **Dokumentasi keamanan:** `docs/SECURITY_STRIDE.md` dan `DOKUMENTASI_REPO_STRIDE.md`.
- **IaC & Kubernetes (3.2):** `k8s/` + `docker/production/` + `.github/workflows/iac-security.yml`; verifikasi lokal 16 Desember 2026 — Checkov `k8s/` 522 passed/0 failed/17 skip terdokumentasi, Checkov `docker/production/` 210 passed/0 failed, Trivy config 0 misconfiguration, kubeconform 25 resource valid, dan smoke test `kind` berhasil. Pemindaian lokal Kubescape CLI v4.0.23 terhadap CIS v1.10.0 pada 23 Desember menghasilkan **79,29%: 26 kontrol lulus, 2 gagal, 5 perlu tinjauan manual**.
- **Verifikasi lokal 23 Desember 2026:** Grafana API `admin/admin` → HTTP 200; Prometheus `/‑/healthy` sehat dan target `app-health` Up; alert test yang dikirim ke Alertmanager tercatat di receiver lokal. ZAP lokal menghasilkan HTML/JSON (62 PASS, 6 WARN, 0 FAIL). Run Actions setelah perbaikan ZAP/Kubescape, ingest event audit aplikasi ke Loki, dan latihan rollback non-production masih perlu diverifikasi.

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
| 3.2 | Infrastructure as Code Security & Hardening | Sebagian, baseline CIS ditambahkan | `k8s/`, `docker/production/`, Checkov + Trivy + kubeconform + Kubescape CIS scan di `.github/workflows/iac-security.yml`; hasil CI CIS masih perlu diverifikasi |
| 3.3 | Network & Cloud Security | Sebagian | Segmen Compose edge/app/backend, Kubernetes default-deny NetworkPolicy, rate limit; firewall cloud/WAF/IDS belum ada |
| 4.1 | Security Quality Gates & Fail-Fast | Sebagian | CI/test dan SonarCloud Quality Gate; Gitleaks dan Trivy CRITICAL menggagalkan job, sedangkan audit dependency masih report-only |
| 4.2 | DAST & Dynamic Testing Integration | Sebagian, masuk CI | ZAP baseline berjalan sesudah test di `.github/workflows/ci.yml`, hasil disimpan sebagai artifact; cakupan masih unauthenticated/passive |
| 4.3 | Pipeline Efficiency & Speed | Sebagian | Concurrency, cache, timeout; workflow masih duplikat |
| 5.1 | Centralized Logging & SIEM Integration | Sebagian, log terpusat tersedia lokal | Audit trail aplikasi dikirim ke Loki via Alloy; belum menjadi SIEM terkelola/HA dan database audit tetap terpisah |
| 5.2 | Real-time Monitoring & Alerting | Sebagian | Prometheus + Blackbox Exporter + Loki rules + Alertmanager + Grafana; receiver demo lokal tersedia, on-call eksternal belum |
| 5.3 | Incident Response & Rollback | Sebagian | Runbook dan script rollout dengan rollback otomatis saat rollout gagal; pemulihan database tetap manual dan perlu latihan |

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

- **Manifest Kubernetes:** `k8s/` (Kustomize) berisi Pod Security Admission `restricted`, deployments dengan rolling update/topology spread, NetworkPolicy default-deny dan allowlist, quota, PDB, HPA, probes, service account tanpa token otomatis, ingress TLS/rate limit, serta job migrasi dan scheduler.
- **Hardening pod/container:** non-root UID, `allowPrivilegeEscalation: false`, filesystem read-only, drop semua capabilities, `seccompProfile: RuntimeDefault`, resource request/limit, probes, dan volume `emptyDir` terbatas.
- **Image produksi:** `docker/production/app.Dockerfile` multi-stage dan `docker/production/web.Dockerfile` memakai Nginx unprivileged.
- **Static analysis IaC:** `.github/workflows/iac-security.yml` menjalankan kubeconform, Checkov, Trivy config, dan Kubescape CLI untuk **CIS Kubernetes Benchmark v1.10.0** terhadap manifest lokal. Workflow memakai image CLI `quay.io/kubescape/kubescape-cli` yang dipin ke digest. Hasil disimpan sebagai `build/iac/kubescape-cis.json` dan disertakan dalam artifact `iac-security-reports` jika scan berhasil.
- **Secrets:** tidak ada manifest Secret berisi nilai rahasia di Git; workload memakai `secretKeyRef` ke Kubernetes Secret yang dibuat di luar repo.

**Hasil verifikasi:** pemeriksaan lokal 16 Desember 2026 melaporkan kubeconform 25 resource valid, Checkov Kubernetes 522 passed/0 failed/17 skip terdokumentasi, Checkov Dockerfile 210 passed/0 failed, Trivy config 0 misconfiguration, dan smoke test `kind` berhasil. Pada 23 Desember 2026, Kubescape CLI v4.0.23 memindai CIS v1.10.0 dan menghasilkan **79,29% compliance (26 pass, 2 fail, 5 action required/manual review)**. Temuan penting: kontrol High `CIS-5.7.3` gagal pada 6 resource; kontrol Medium `CIS-5.4.1` gagal pada 5 dari 6 resource. Ini adalah scan lokal; artifact GitHub Actions harus diverifikasi setelah workflow memakai image CLI yang benar.

**Cara membuktikan:**

```powershell
# Jalankan workflow IaC Security Scan di GitHub Actions.
# Ambil artifact iac-security-reports dari run terbaru dan periksa kubescape-cis.json.

# Scan lokal PowerShell; menjalankan CLI image (bukan image server/operator).
New-Item -ItemType Directory -Force -Path build/iac | Out-Null
docker run --rm --mount "type=bind,source=$($PWD.Path),target=/repo" `
  quay.io/kubescape/kubescape-cli@sha256:48bf3e3c7e85062550ee15ef07b15f5bc21f4226f3811a64bca4e42f3dd15870 `
  scan framework cis-v1.10.0 /repo/k8s --format json --format-version v2 `
  --output /repo/build/iac/kubescape-cis.json
```

**Status, gap, dan estimasi rubrik:** static analysis dan hardening dasar sudah ada, tetapi scan CIS lokal masih menunjukkan 2 kontrol gagal (termasuk kontrol High security context) dan 5 kontrol memerlukan tinjauan manual. Nilai **2–3/5** lebih jujur sampai temuan ditinjau/diperbaiki dan artifact CI dari image CLI yang benar tersedia. Nilai 4 belum aman; repo tidak memakai Terraform/Ansible, beberapa kontrol benchmark memerlukan cluster runtime, dan image release masih perlu dipromosikan sebagai digest.

---

### 3.3 Network & Cloud Security

**Bukti di repository:**

- **Segmentasi Docker Compose:** `docker-compose.yml` memisahkan `edge_network` (web dan tunnel), `app_network` internal (web↔PHP-FPM), dan `backend_network` (app, DB, Redis, worker). DB/Redis tidak memiliki port host dan tidak berada di edge network.
- **Network firewall policy Kubernetes:** `k8s/networkpolicies.yaml` menerapkan default-deny ingress/egress, lalu membuka DNS dan alur yang diperlukan saja: ingress controller→web, web→app:9000, backend→DB:3306. Ini menjadi kontrol firewall L4 di cluster, dengan syarat CNI menegakkan NetworkPolicy.
- **Ingress/WAF dasar:** `k8s/ingress.yaml` menerapkan TLS redirect, batas body, dan rate limit NGINX Ingress. Ini bukan pengganti WAF terkelola.
- **Rate limit dan least privilege aplikasi:** konfigurasi Nginx, Laravel RateLimiter, middleware role, dan policies yang tercatat di bagian sebelumnya.

**Yang belum ada:** firewall/security group cloud provider sebagai IaC, konfigurasi WAF/Cloudflare edge yang dapat diverifikasi dari repo, load balancer produksi yang diuji, serta Suricata/Snort. `trustProxies(at: '*')` juga masih perlu dibatasi berdasarkan rentang proxy tepercaya sebelum produksi.

**Cara membuktikan:**

```bash
docker compose config --quiet
docker compose ps
kubectl kustomize k8s | grep -n -A12 -B2 'kind: NetworkPolicy'
curl -I http://127.0.0.1:8000
```

Jalankan juga `StrideSecurityTest` dan `SecurityHeadersTest`; NetworkPolicy hanya efektif di cluster dengan CNI yang mendukungnya.

**Status, gap, dan estimasi rubrik:** ada least privilege, segmentasi, dan NetworkPolicy/firewall policy; firewall cloud/WAF/IDS belum ada. Nilai **3/5 realistis** dengan bukti konfigurasi dan tes runtime. Nilai 4 belum aman tanpa verifikasi aturan firewall/WAF/cloud atau bukti enforcement pada cluster.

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

- `.github/workflows/ci.yml` menjalankan migrasi SQLite di runner, menyalakan Laravel, memeriksa `/up`, lalu memindai aplikasi lokal dengan ZAP baseline. Container ZAP memakai `host.docker.internal` melalui `host-gateway`, bukan `localhost` di dalam container.
- Langkah verifikasi memastikan `zap-report.html` dan `zap-report.json` benar-benar dibuat; keduanya diunggah sebagai artifact `dast-zap-reports` selama 14 hari.
- Uji lokal 23 Desember 2026 dengan ZAP 2.17.0 mencapai aplikasi, menghasilkan **62 PASS, 6 WARN, 0 FAIL**, dan membuat laporan HTML/JSON. Artifact CI sebelumnya hanya berisi log server karena target ZAP di dalam container tidak terjangkau; workflow sudah diperbaiki, tetapi run Actions baru tetap harus dicek.
- `-I` mengabaikan warning untuk status exit, bukan menghapus temuan dari laporan. Pemindaian tetap baseline unauthenticated/passive; koleksi Postman STRIDE menjadi bukti manual untuk 401/403/429, security headers, dan endpoint `.env`.

**Batas cakupan:** scan belum authenticated, belum active attack scan, dan targetnya aplikasi sementara di runner—bukan staging produksi.

**Cara membuktikan:** buka Actions → workflow **CI** → run terbaru → pastikan langkah ZAP dan **Verify DAST reports were generated** hijau. Unduh `dast-zap-reports` dan pastikan ada `zap-report.html`, `zap-report.json`, serta `laravel-server.log`. Jangan gunakan hasil artifact lama yang hanya berisi log server.

**Status, gap, dan estimasi rubrik:** DAST kini terotomasi sebelum perubahan dapat dianggap lulus CI, sehingga nilai **3/5 dapat dibela setelah bukti workflow hijau tersedia**. Nilai 4 belum aman tanpa scan staging yang terikat ke proses release, cakupan autentikasi/role, serta kebijakan severity dan triage yang teruji.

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

- `ActivityLogger` tetap menyimpan jejak audit ke database dan mengeluarkan event terstruktur `security.audit` melalui channel khusus `security_audit` (`storage/logs/security-audit-*.log`). Payload log dibatasi ke nama event, user ID, dan IP; password/token tidak dimasukkan.
- `docker-compose.observability.yml` menyediakan Loki dan Grafana Alloy. Alloy membaca `storage/logs/security-audit-*.log` secara read-only (hanya channel audit) dan mengirimnya ke Loki; Loki menyimpan data lokal dengan retention 30 hari.
- Grafana diprovisi dengan data source Loki dan Prometheus. UI Grafana/Prometheus hanya di-bind ke `127.0.0.1`; Loki tidak dipublikasikan ke host.
- Untuk demo lokal, jika password Grafana tidak diisi di `.env`, login awal memakai `admin` / `admin`. Alertmanager mengirim alert ke receiver internal yang hanya mencatat nama alert serta severity; tidak diperlukan webhook eksternal.
- `StrideGapMitigationTest` memverifikasi event audit disimpan ke database dan dicatat ke log Laravel.

**Batas cakupan:** ini agregasi lokal untuk demonstrasi, bukan SIEM terkelola/HA. Activity log database tetap berada di database aplikasi; Loki lokal belum immutable/tahan manipulasi, belum ada korelasi multi-sumber lanjutan, dan storage produksi perlu enkripsi, backup, akses terbatas, serta retensi kebijakan organisasi. Jangan gunakan password default selain untuk demo localhost.

**Cara membuktikan (PowerShell):**

```powershell
docker compose -f docker-compose.yml -f docker-compose.observability.yml --profile observability up -d
docker compose -f docker-compose.yml -f docker-compose.observability.yml --profile observability ps
```

Di output `ps`, pastikan Grafana memiliki `127.0.0.1:3000->3000` dan Prometheus `127.0.0.1:9090->9090`. Buka `http://127.0.0.1:3000` (demo localhost pertama: `admin` / `admin`; ubah jika diminta), pilih **Explore → Loki**, lalu cari `{service="laravel"}`. Untuk melihat alert lokal: `docker compose -f docker-compose.yml -f docker-compose.observability.yml --profile observability logs --tail=20 alert-receiver`. Jangan jalankan percobaan login gagal pada production.

**Status dan estimasi rubrik:** agregasi log terpusat sudah diimplementasikan untuk local/demo. Nilai **3/5 mungkin setelah stack berjalan dan event terlihat di Loki**. Nilai 4 belum aman tanpa SIEM/retensi tahan manipulasi serta validasi operasi yang lebih matang.

---

### 5.2 Real-time Monitoring & Alerting

**Bukti di repository:**

- Compose profile observability menambahkan Prometheus, Blackbox Exporter, Grafana, dan Alertmanager.
- Blackbox Exporter memeriksa endpoint `web/up`; Prometheus mengeluarkan alert jika endpoint gagal satu menit atau melambat lebih dari 2,5 detik selama lima menit.
- Loki Ruler menghitung event login gagal dan mengeluarkan alert `RepeatedFailedLogins` jika lebih dari lima dalam lima menit.
- Alertmanager mengirim alert ke receiver lokal default; receiver hanya mencatat nama alert dan severity ke log container. Untuk webhook eksternal, konfigurasi receiver perlu diubah dan diuji secara terpisah.
- Seluruh port UI Prometheus/Grafana hanya bind ke loopback host; layanan internal dan receiver tidak dipublikasikan ke host.

**Cara membuktikan:**

1. Jalankan observability profile dengan perintah pada bagian 5.1; untuk demo localhost tidak perlu mengisi password/webhook di `.env`.
2. Buka `http://127.0.0.1:9090`, pilih **Status → Targets**, dan pastikan `app-health` berstatus **UP**. Endpoint sehat juga dapat diperiksa dengan `curl.exe -i http://127.0.0.1:9090/-/healthy`.
3. Untuk menguji `RepeatedFailedLogins`, gunakan hanya environment uji: lakukan 3 login gagal dengan alamat demo, tunggu lebih dari satu menit, lalu 3 lagi; tunggu sampai evaluasi rule.
4. Lihat penerimaan alert lokal dengan `docker compose -f docker-compose.yml -f docker-compose.observability.yml --profile observability logs --tail=20 alert-receiver`. Receiver demo hanya mencetak nama alert dan severity.

Jangan uji login atau hentikan service pada production. Default admin/password dan receiver lokal hanya untuk demo localhost.

**Status dan estimasi rubrik:** kini ada metrik health, aturan anomali login, alert, dan jalur eskalasi konfigurabel. Nilai **3/5 dapat dibela setelah uji end-to-end sukses**. Nilai 4 belum dapat diklaim sebelum alert delivery diuji, dashboard operasional dilengkapi, false-positive dikalibrasi, dan profile lokal diganti platform produksi HA.

---

### 5.3 Incident Response & Rollback

**Bukti di repository:**

- `docs/operations/INCIDENT_RESPONSE_AND_ROLLBACK.md` menetapkan severity, peran yang harus diisi, triage, preservasi bukti, containment, recovery, validasi, dan penutupan insiden.
- `scripts/deploy-k8s-with-rollback.sh` menerima image digest immutable, mengubah image app/worker/web, memantau rollout, dan mengembalikan image sebelumnya jika perubahan atau health rollout gagal.
- Runbook memisahkan rollback kode dari pemulihan database/data; proses restore membutuhkan backup teruji dan persetujuan data owner.

**Batas cakupan:** script belum dijalankan terhadap cluster aktif; script mengelola Deployment app/worker/web, bukan scheduler CronJob, migration Job, migrasi/restore data. Proses kontak/owner masih placeholder yang harus diisi tim. Rollback tidak boleh dianggap berhasil sampai rollout dan endpoint health kembali normal.

**Cara membuktikan:** lakukan review script tanpa menjalankannya pada production, demonstrasikan di cluster non-production dengan image digest uji yang sengaja gagal health check, lalu tunjukkan log rollback, revision/image yang dipulihkan, dan hasil `/up`. Isi role/contact lewat sistem internal sebelum production.

**Status dan estimasi rubrik:** ada SOP dan mekanisme rollback otomatis pada kegagalan rollout dalam script. Nilai **3/5 realistis setelah tabletop/cluster demo sukses**; nilai 4 perlu latihan insiden terjadwal, kontak operasional terisi, backup restore test, dan pipeline deployment yang memanggil helper secara terkontrol.

---

## 3. Mapping ke Laporan

| Poin | Tempat di laporan | Cara menempatkan bukti |
|---|---|---|
| 2.3 Secrets | Bab 3.1 (Information Disclosure) | Lampirkan `.env.example`, `.gitignore`, `.dockerignore`, `docker-compose.yml`. |
| 2.2 SCA | Bab 3.1/3.2 | Tulis sebagai audit dependency manual atau tambahkan `composer audit` sebagai bukti. |
| 3.1, 3.2, 3.3 | Bab 2.1.3 (Arsitektur Deployment) dan 3.1 (Kontrol Keamanan) | Tunjukkan `Dockerfile`, `nginx/default.conf`, `docker-compose.yml`, `k8s/`, dan `docker/production/`. |
| 4.1, 4.3 | Bab 2.1.4 (CI/CD Pipeline) dan 3.2 (Pengujian Otomatis) | Tunjukkan workflow GitHub Actions (termasuk `iac-security.yml`) dan hasil test. |
| 4.2 DAST | Bab 3.3 (ZAP) dan 3.4 (Postman) | Tunjukkan `zap.yaml`, `zap-report.html`, dan koleksi Postman. |
| 5.1 Logging | Bab 3.1 (Repudiation) dan 3.2 | Tunjukkan `ActivityLogger`, Audit UI, Loki/Alloy, dan hasil query log. |
| 5.2 Monitoring | Bab 3.2 dan 4.2 | Tunjukkan Prometheus Targets/Alerts, Grafana, Loki rule, serta alert yang tercatat di receiver lokal; webhook eksternal hanya jika diuji. |
| 5.3 Incident response | Bab 4.2 | Tunjukkan runbook, script rollback, dan hasil latihan non-production. |

---

## 4. Prioritas Perbaikan

1. **Tindak lanjuti advisory dependency:** review artifact Composer/npm dan perbarui paket terdampak; setelah aman, ubah audit dari report-only menjadi gate.
2. **Pertahankan secret/image scanning:** Gitleaks dan Trivy sudah berjalan; review temuan dan artifact setiap run.
3. **Perluas cakupan gate Trivy** jika kebijakan proyek menghendaki severity HIGH selain CRITICAL.
4. **Verifikasi ZAP CI:** pastikan `/up` healthcheck, hasil ZAP, dan artifact `dast-zap-reports` berhasil pada PR; tetapkan required status check di branch protection jika scan harus memblokir merge.
5. **Verifikasi observability end-to-end:** jalankan profile lokal, pastikan log muncul di Loki, Prometheus targets UP, dan alert tercatat di `alert-receiver`.
6. **Latih incident response/rollback di non-production:** isi owner/contact internal, uji rollout gagal, dan uji backup restore tanpa menyentuh produksi.
7. **Verifikasi workflow IaC/Kubescape:** pastikan `.github/workflows/iac-security.yml` hijau setelah push, cek artifact CIS `kubescape-cis.json`, pastikan framework cocok dengan versi cluster, dan evaluasi digest image produksi.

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
