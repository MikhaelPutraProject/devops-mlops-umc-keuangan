# Sistem Manajemen Keuangan UMC (Unisbank Media Center) — `v1.0.0`

[![CI/CD — UMC Keuangan](https://github.com/MikhaelPutraProject/devops-mlops-umc-keuangan/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/MikhaelPutraProject/devops-mlops-umc-keuangan/actions/workflows/ci-cd.yml)
![Release](https://img.shields.io/badge/release-v1.0.0-6366f1?style=flat)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat)
![MySQL](https://img.shields.io/badge/MySQL-8.0%20%2F%20MariaDB-4479A1?style=flat)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat)

## 🌐 Live Demo Aplikasi
Aplikasi ini telah di-*deploy* dan dapat diakses langsung secara online melalui tautan berikut:  
👉 **[https://umcproject.web.id/umc-keuangan](https://umcproject.web.id/umc-keuangan)**

### 🔐 Akun Akses Sistem (Login Credentials)
Gunakan akun berikut untuk menguji coba fitur berdasarkan hak akses (*Role-Based Access Control*):

| Peran Pengguna | Username | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Bendahara UMC** | `bendahara` | `PasswordUMC#2026` | **Full Access (CRUD):** Kelola Uang Kas, Arus Kas, Master Anggota, Anggaran Bulanan, Export Excel/CSV, Cetak PDF, Backup Database SQL, & Ganti Password Mandiri |
| **Ketua UKM UMC** | `ketua` | `PasswordUMC#2026` | **Monitoring & Audit (Read-Only):** Pantau saldo, grafik analitik, anggaran, Smart Finance Insight, Master Anggota, Audit Log penuh, Export Excel/CSV, Cetak PDF, & Ganti Password Mandiri |

---

## Deskripsi
Aplikasi web manajemen keuangan modern (*Dark Glassmorphism UI*) dengan standar keamanan ketat untuk mengelola, memantau, dan mengaudit arus keuangan **UKM Unisbank Media Center (UMC)**. Dirancang modular agar mudah dirawat, responsif di desktop maupun HP, serta dilengkapi analitik visual, kontrol anggaran, proyeksi kas, dan pipeline CI/CD otomatis.

Lihat riwayat lengkap perubahan pada **[`CHANGELOG.md`](CHANGELOG.md)**.

## Anggota Kelompok

| No | Nama Lengkap | NIM | Akun GitHub | Peran Awal |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Mikhael Putra Wijaya | 23.01.53.0001 | [github.com/MikhaelPutraProject](https://github.com/MikhaelPutraProject) | Repository Owner |
| 2 | Imam Pandu Samputa | 23.01.53.0025 | [github.com/imampandu](https://github.com/imampandu) | Collaborator |
| 3 | Putri Della Jasiska | 23.01.53.0011 | [github.com/putridellajasiska07](https://github.com/putridellajasiska07) | Collaborator |

---

## Fitur Utama (`v1.0.0`)
1. **Autentikasi, RBAC & Keamanan Ketat:**
   - Password hashing **Bcrypt** (`password_hash`), *Show/Hide Password* eksternal bebas inline JS, serta **Ganti Password Mandiri** dengan indikator kekuatan password & rotasi sesi/CSRF otomatis.
   - Proteksi **Brute-Force** (lockout otomatis 15 menit setelah 5x gagal login), auto-timeout sesi 30 menit, validasi **CSRF Token**, **CSP ketat tanpa inline `<script>`**, serta proteksi **HTTP 403** di Apache & `.htaccess` untuk seluruh direktori internal.
   - Pembagian hak akses **RBAC** ketat antara **Bendahara** dan **Ketua UKM** (12 aksi mutasi terkunci `HTTP 403` bagi Ketua).
2. **Audit Log Aktivitas (*Append-Only*):**
   - Mencatat setiap login, logout, lockout, pergantian password, CRUD kas/transaksi/anggota/anggaran, export CSV, cetak laporan PDF, dan backup SQL secara otomatis lengkap dengan alamat IP dan filter pencarian.
3. **Anti-Duplikasi Kas, Rekap Bulanan & Master Data Anggota:**
   - Kunci unik `(nim_anggota, bulan_tagihan)` mencegah pembayaran ganda; **Rekap Kas Bulanan** 12 bulan interaktif; serta **Master Data Anggota UMC** yang terhubung ke dropdown pilih cepat pada form Tambah Kas.
4. **Filter Rentang Tanggal, Sorting, Pagination & Active Filter Chips:**
   - Pencarian instan, filter bulan/arus/rentang tanggal (*auto-swap* jika terbalik), sorting berbasis *whitelist* anti-SQLi, pagination server-side, dan **Active Filter Chips** dengan tombol hapus filter satuan.
5. **Upgrade Export Excel/CSV & Laporan Resmi A4 Siap Cetak / PDF:**
   - Export CSV terfilter atau penuh (dengan blok **Ringkasan Keuangan Periode**, metadata filter, & sanitasi anti CSV Formula Injection) + Export Master Anggota.
   - Halaman cetak resmi **`src/laporan_cetak.php`** dengan kop **UKM UMC**, nomor dokumen otomatis (`UMC/KEU/...`), CSS `@media print` A4, dan blok pengesahan Ketua & Bendahara.
6. **Dashboard Analitik Visual (Chart.js Suite):**
   - Grafik **Arus Kas Bulanan** (switcher **Bar/Line**) dan **Doughnut Distribusi Pengeluaran per Kategori** yang mengikuti filter periode aktif serta panel dapat diringkas (*collapse*).
7. **Sistem Anggaran (Budgeting) & Alert Limit:**
   - Penetapan pagu pengeluaran per kategori per bulan dengan progress bar realisasi dan peringatan otomatis (**Kuning ≥80%**, **Merah >100%**).
8. **Smart Finance Insight (Proyeksi Saldo & Deteksi Anomali):**
   - Proyeksi saldo bulan depan berbasis *Weighted Moving Average*, estimasi *burn rate* & *runway* kas, serta deteksi outlier pengeluaran otomatis (Z-score & rasio *leave-one-out*) dengan badge **Perlu Review** di tabel transaksi.
9. **UX Mobile-First & Smart Currency Input:**
   - Preview format Rupiah real-time (`Format: Rp ...`) + tombol nominal cepat (`10k`, `15k`, `20k`, dst.) dan navbar responsif dengan menu hamburger collapse.

---

## Arsitektur Modular
```text
├── .github/workflows/ci-cd.yml     # Pipeline CI/CD (Lint, Strict Unit Test, Trivy Scan, Migration Test, E2E, GHCR)
├── docker/                         # Hardening Apache & PHP-FPM/mod_php config
├── docs/
│   ├── database.sql                # Skema lengkap 6 tabel (fresh install)
│   ├── PANDUAN_UPDATE_HOSTING.md   # Panduan update aman ke hosting produksi
│   └── migrations/                 # Migrasi berurutan 001–004 & all_migrations_v1.0.0.sql
├── src/
│   ├── index.php, login.php, logout.php, laporan_cetak.php, health.php
│   ├── config/                     # env.php, database.php, security.php (+ .htaccess 403)
│   ├── includes/                   # helpers, audit, anggota, export, analytics, anggaran, insights (+ .htaccess 403)
│   ├── partials/                   # navbar, stat_cards, rekap_kas, charts, budget_alerts, smart_insights, modals (+ .htaccess 403)
│   └── assets/                     # CSS & JS eksternal (dashboard, charts, print_report, login)
├── tests/
│   ├── security_test.php           # 100+ unit & static security QA tests (strict E_ALL)
│   ├── verify_migrations.sh        # Uji migrasi SQL 001–004 + bundel idempoten v1.0.0
│   └── smoke_test.sh               # Pengujian E2E HTTP lengkap (RBAC, CRUD, Lockout, Export, PDF, Charts, Budgeting, Insights)
├── Dockerfile & docker-compose.yml
├── CHANGELOG.md & VERSION
```

---

## Menjalankan Secara Lokal dengan Docker Compose
```bash
cp .env.example .env
docker compose up -d --build
```
- Aplikasi web: `http://localhost:8080`
- Healthcheck endpoint: `http://localhost:8080/health.php` *(mengembalikan `"status":"ok"` dan `"version":"1.0.0"`)*
- (Opsional) Jalankan bersama **phpMyAdmin** di port `8081`:
  ```bash
  docker compose --profile tools up -d
  ```
- Menghentikan container:
  ```bash
  docker compose down
  ```

## Update ke Hosting Produksi (`umcproject.web.id`)
Untuk memperbarui instalasi yang sudah berjalan di hosting tanpa menghapus data lama, ikuti langkah lengkap di **[`docs/PANDUAN_UPDATE_HOSTING.md`](docs/PANDUAN_UPDATE_HOSTING.md)** dan jalankan skrip idempoten **[`docs/migrations/all_migrations_v1.0.0.sql`](docs/migrations/all_migrations_v1.0.0.sql)** sekali melalui phpMyAdmin.

## Pengujian Otomatis & QA
```bash
# 1. PHP syntax lint & strict E_ALL unit/security tests
find src tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php -d error_reporting=E_ALL -d display_errors=1 tests/security_test.php

# 2. Uji migrasi SQL berurutan (001–004) & bundel idempoten v1.0.0 (saat container DB berjalan)
bash tests/verify_migrations.sh umc-keuangan-db

# 3. End-to-end HTTP smoke test penuh (saat container Docker berjalan)
bash tests/smoke_test.sh http://127.0.0.1:8080
```

## Pipeline CI/CD (GitHub Actions)
Workflow di [`.github/workflows/ci-cd.yml`](.github/workflows/ci-cd.yml) berjalan otomatis pada setiap `push` dan `pull_request` ke `main`:
1. **PHP Lint & Security Tests:** Validasi sintaks PHP/Bash dan eksekusi `tests/security_test.php` (strict `E_ALL`).
2. **Trivy Container & Config Security Scan:** Pemindaian kerentanan image Docker & misconfiguration IaC/Dockerfile (`CRITICAL,HIGH`).
3. **Docker Build, Migration Check & E2E Smoke Test:** Validasi `docker compose`, uji migrasi SQL `001`–`004` + bundel `v1.0.0`, eksekusi penuh `tests/smoke_test.sh`, dan verifikasi *zero PHP warnings/errors* pada log Apache.
4. **Publish Docker Image (GHCR) & Optional SSH Deploy:** Publikasi otomatis image ke `ghcr.io/<owner>/devops-mlops-umc-keuangan` saat merge ke `main`.
