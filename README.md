# Unknown Rider Web

Aplikasi Laravel untuk pengelolaan komunitas Unknown Rider. Versi ini menghapus fungsi Live GPS Tracking dan menambahkan sejumlah mitigasi keamanan berdasarkan STRIDE.

## Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- MySQL 8 (atau database yang didukung Laravel)
- Docker dan Docker Compose (opsional)

## Menjalankan secara lokal

1. Salin `.env.example` menjadi `.env`.
2. Isi `DB_PASSWORD` dan `DB_ROOT_PASSWORD` dengan password acak yang kuat (Docker akan menolak start bila nilainya kosong). Jangan commit file `.env`.
3. Jalankan `composer install` dan `npm install`.
4. Buat application key: `php artisan key:generate`.
5. Pastikan MySQL hidup dan nilai koneksi database di `.env` sesuai.
6. Buat backup database terlebih dahulu bila ini instalasi lama, karena migration GPS akan menghapus tabel riwayat koordinat. Lalu jalankan migration: `php artisan migrate`.
7. Build asset: `npm run build`.
8. (Opsional) Isi `INITIAL_ADMIN_EMAIL` dan `INITIAL_ADMIN_PASSWORD` pada `.env`, lalu jalankan `php artisan db:seed --class=AdminUserSeeder` untuk membuat akun admin pertama.
9. Jalankan aplikasi: `php artisan serve`.

## Menjalankan dengan Docker

1. Salin `.env.example` menjadi `.env` dan isi kedua password database dengan password acak yang kuat.
2. Jalankan `composer install` dan `npm install && npm run build` pada project.
3. Jalankan `php artisan key:generate`.
4. Jalankan `docker compose up -d --build`.
5. Jalankan migration di container aplikasi: `docker compose exec app php artisan migrate --force`.
6. (Opsional) Isi `INITIAL_ADMIN_EMAIL` dan `INITIAL_ADMIN_PASSWORD` pada `.env`, lalu jalankan `docker compose exec app php artisan db:seed --class=AdminUserSeeder`.
7. Buka `http://localhost:8000`.

Untuk volume database lama, variabel `MYSQL_*` hanya digunakan saat volume MySQL pertama kali dibuat. Jangan hapus volume sebelum backup. Jika volume lama masih menggunakan akun root, buat akun aplikasi `unknown_rider_app` dengan hak akses hanya ke database `rockbikers_db`, lalu samakan nilainya dengan `DB_USERNAME` dan `DB_PASSWORD`. Database hanya tersedia di jaringan internal Docker dan tidak dipublikasikan ke host. Web hanya di-bind ke `127.0.0.1` untuk lingkungan pengembangan. Atur reverse proxy dan HTTPS sebelum deployment publik, lalu set `APP_ENV=production` dan `APP_DEBUG=false`. Cookie sesi otomatis memakai atribut `Secure` saat `APP_ENV=production`; jangan set `SESSION_SECURE_COOKIE=false` di production.

## Menjalankan di Kubernetes (lokal dengan kind)

Manifest Kubernetes ada di `k8s/` (Kustomize). Image produksi dibangun dari `docker/production/app.Dockerfile` (PHP-FPM non-root) dan `docker/production/web.Dockerfile` (Nginx unprivileged pada port 8080).

1. Build image produksi:
   ```bash
   docker build -f docker/production/app.Dockerfile -t unknown-rider-app:1.0.0 .
   docker build -f docker/production/web.Dockerfile -t unknown-rider-web:1.0.0 .
   ```
2. Buat cluster kind dan muat image ke node:
   ```bash
   kind create cluster --name unknown-rider
   kind load docker-image unknown-rider-app:1.0.0 unknown-rider-web:1.0.0 --name unknown-rider
   ```
3. Terapkan namespace lalu buat Secret di luar Git (gunakan Git Bash/WSL atau isi variabelnya terpisah di PowerShell):
   ```bash
   kubectl apply -f k8s/namespace.yaml
   kubectl -n unknown-rider create secret generic unknown-rider-secrets \
     --from-literal=APP_KEY="$(php artisan key:generate --show)" \
     --from-literal=DB_USERNAME=unknown_rider_app \
     --from-literal=DB_PASSWORD="$(openssl rand -hex 16)" \
     --from-literal=DB_ROOT_PASSWORD="$(openssl rand -hex 16)"
   ```
4. Terapkan manifest dan tunggu migrasi selesai:
   ```bash
   kubectl apply -k k8s
   kubectl -n unknown-rider wait --for=condition=Complete job/unknown-rider-migrate --timeout=180s
   kubectl -n unknown-rider get pods
   ```
5. Akses lewat port-forward:
   ```bash
   kubectl -n unknown-rider port-forward svc/web 8080:80
   curl -I http://127.0.0.1:8080/
   ```

Catatan operasional:

- `k8s/ingress.yaml` memakai host contoh `unknown-rider.example.com`, `ingressClassName: nginx`, dan anotasi cert-manager `letsencrypt-prod`; sesuaikan dengan domain dan issuer Anda. HPA membutuhkan metrics-server. NetworkPolicy hanya ditegakkan bila CNI mendukung (misalnya Calico atau Cilium).
- StatefulSet MySQL disediakan untuk demo/lokal. Untuk produksi gunakan database terkelola, hapus `k8s/mysql-statefulset.yaml` dan `k8s/mysql-service.yaml`, lalu arahkan `DB_HOST` pada `k8s/configmap.yaml` ke database tersebut.
- Job migrasi memakai nama tetap; sebelum menjalankan ulang, hapus dulu: `kubectl -n unknown-rider delete job unknown-rider-migrate --ignore-not-found`.
- Untuk produksi, pin image dengan digest registry dan pertimbangkan `imagePullPolicy: Always`. Anotasi `checkov.io/skip*` pada manifest menjelaskan pengecualian untuk demo lokal.
- Secret tidak pernah disimpan di Git. Untuk produksi gunakan External Secrets Operator, Vault, atau Sealed Secrets.

## Keamanan IaC dan static analysis

Manifest Kubernetes menerapkan namespace dengan Pod Security Admission `restricted`, container non-root dengan UID di atas 10000, `readOnlyRootFilesystem`, `drop: ALL`, `seccompProfile: RuntimeDefault`, probe startup/readiness/liveness, batas resource, NetworkPolicy default-deny, PDB, HPA, `ResourceQuota`, `LimitRange`, TLS redirect di Ingress, dan ServiceAccount tanpa automount token.

Workflow `.github/workflows/iac-security.yml` menjalankan static analysis pada setiap push/PR dan menggagalkan job jika ada temuan:

- Checkov 3.4.15 untuk manifest Kubernetes dan Dockerfile produksi.
- Trivy 0.77.0 mode `config` untuk manifest Kubernetes dan Dockerfile produksi (semua severity).
- kubeconform v0.8.0 untuk validasi skema hasil render Kustomize.

Verifikasi lokal:

```bash
kubectl kustomize k8s > /tmp/rendered.yaml
docker run --rm -v "$PWD:/repo" bridgecrew/checkov:3.4.15 -d /repo/k8s --framework kubernetes --compact
docker run --rm -v "$PWD:/repo" bridgecrew/checkov:3.4.15 -d /repo/docker/production --framework dockerfile --compact
docker run --rm -v "$PWD:/repo" aquasec/trivy:0.77.0 config --quiet --severity LOW,MEDIUM,HIGH,CRITICAL --exit-code 1 /repo/k8s
docker run --rm -v "$PWD:/repo" aquasec/trivy:0.77.0 config --quiet --severity LOW,MEDIUM,HIGH,CRITICAL --exit-code 1 /repo/docker/production
```

Hasil verifikasi lokal 16 Desember 2026: Checkov melaporkan 522 passed, 0 failed, dan 17 skipped pada manifest Kubernetes; 17 skip tersebut adalah pengecualian terdokumentasi pada anotasi resource untuk `CKV_K8S_15` (IfNotPresent untuk image lokal), `CKV_K8S_35` (Laravel membaca konfigurasi dari environment variable; nilai Secret dibuat di luar Git), dan `CKV_K8S_43` (promosi digest dilakukan saat rilis produksi). Dockerfile produksi lulus 210 pemeriksaan Checkov. Trivy config melaporkan 0 misconfiguration dan kubeconform memvalidasi 25 resource.

## Pengujian

Jalankan `php artisan test`. Tes keamanan yang ditambahkan memeriksa akses dashboard, pembatasan role, perlindungan dari mass assignment role saat registrasi, tidak tersedianya endpoint GPS, security headers, dan path repository yang tidak boleh dapat diakses lewat HTTP.

## Fitur GPS yang dihapus

- Endpoint `/api/tracking/update` dan `/api/tracking/get` dihapus.
- Tracking controller dan model lokasi dihapus.
- UI peta, tombol mulai/stop GPS, Leaflet, dan pengiriman koordinat dari dashboard dihapus.
- Migration baru menghapus tabel `location_histories` dan `tracking_locations` dari database saat migration dijalankan.

Diagram pada folder `docs/design/` merupakan artefak desain lama dan masih memuat alur GPS; diagram tersebut belum diperbarui pada paket ini. Migration lama tetap dipertahankan sebagai riwayat perubahan skema. Migration penghapusan GPS tidak dapat memulihkan data koordinat yang telah dihapus saat di-rollback.

## Struktur dokumentasi dan keamanan

- `docs/SECURITY_STRIDE.md` — ringkasan threat model, mitigasi, dan catatan pengujian.
- `docs/design/` — diagram DFD, flowchart, dan use case.
- `docs/security/zap.yaml` — konfigurasi pemindaian OWASP ZAP. Hasil scan (`zap-report.*`) bersifat lokal dan tidak disimpan di repository.

File sensitif seperti `.env`, `vendor/`, `node_modules/`, `storage/logs`, database SQL, dan hasil scan tidak diikutsertakan ke Git maupun ke build context Docker (`.dockerignore`). Web server hanya menyajikan folder `public/`, sehingga kode aplikasi dan dokumentasi tidak dapat diakses dari browser. Security headers juga dipasang di level aplikasi (`app/Http/Middleware/SecurityHeaders.php`) sebagai lapisan cadangan ketika aplikasi dijalankan tanpa Nginx.

Lihat [docs/SECURITY_STRIDE.md](docs/SECURITY_STRIDE.md) untuk ringkasan threat model dan mitigasi.
