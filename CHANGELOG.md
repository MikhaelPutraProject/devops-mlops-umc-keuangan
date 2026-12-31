# Changelog — Sistem Manajemen Keuangan UMC

Seluruh perubahan penting pada proyek **UMC Finance Hub** dicatat pada dokumen ini mengikuti format [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/).

---

## [1.0.0] — 2027-01-11

Rilis stabil pertama (**v1.0.0**) hasil program pengembangan harian 17 hari (26 Desember 2026 – 11 Januari 2027) yang meningkatkan arsitektur, keamanan, fitur keuangan, analitik visual, otomatisasi pengujian, dan kesiapan produksi.

### Added (Fitur Baru)
- **Containerization & DevOps CI/CD (Hari 1 & 16):**
  - `Dockerfile` (PHP 8.3 + Apache hardened), `docker-compose.yml` (App + MySQL 8.0 + profil opsional phpMyAdmin), endpoint `/health.php`, serta loader `.env` (`src/config/env.php`).
  - Pipeline GitHub Actions (`.github/workflows/ci-cd.yml`) mencakup PHP syntax lint, unit test strict `E_ALL`, **Trivy Container & IaC Security Scan**, uji migrasi SQL berurutan (`001`–`004`), Docker E2E HTTP smoke test, audit log Apache *zero PHP warnings*, publikasi GHCR, dan deploy opsional via SSH.
- **Ganti Password Mandiri (Hari 3):**
  - Modal `#modalGantiPassword` untuk **Bendahara** & **Ketua** dengan validator kekuatan password real-time (8–72 karakter, huruf besar, huruf kecil, angka, simbol), rotasi Session ID & CSRF token otomatis pasca-perubahan.
- **Audit Log Aktivitas (Hari 4):**
  - Tabel `audit_logs` (`docs/migrations/001_add_audit_logs.sql`), modul `src/includes/audit.php`, serta modal `#modalAuditLog` dengan pencarian & filter kategori aksi (*append-only*, read-only untuk transparansi Ketua).
- **Anti-Duplikasi Kas & Rekap Kas Bulanan (Hari 5):**
  - Kunci unik `uq_uang_kas_nim_bulan` (`docs/migrations/002_unique_uang_kas_nim_bulan.sql`) yang mencegah pembayaran ganda untuk NIM & bulan yang sama, serta panel interaktif **Rekap Kas Bulanan** 12 bulan (`src/partials/rekap_kas.php`).
- **Master Data Anggota UMC (Hari 6):**
  - Tabel `anggota` (`docs/migrations/003_add_anggota.sql`), modul `src/includes/anggota.php`, modal `#modalAnggota` (CRUD Bendahara, Read-Only Ketua), dan dropdown pilih cepat anggota di form Tambah Kas (`#pilihAnggotaKas`).
- **Filter Rentang Tanggal, Sorting, Pagination & Active Filter Chips (Hari 7 & 8):**
  - Filter `dari`/`sampai` dengan *auto-swap* bila terbalik, sorting berbasis *whitelist* aman anti-SQLi, pagination server-side (`src/partials/pagination.php`), dan **Active Filter Chips** (`#activeFilterChips`) dengan hapus filter satuan.
- **Upgrade Total Export Excel/CSV (Hari 9):**
  - Modul `src/includes/export.php`: export CSV terfilter mengikuti seluruh filter aktif, blok **Ringkasan Keuangan Periode**, metadata filter, dropdown pilihan **Export Terfilter / Semua Keuangan / Master Anggota**, dan sanitasi anti CSV Formula Injection.
- **Dashboard Analitik Visual — Chart.js Suite (Hari 10):**
  - Modul agregasi `src/includes/analytics.php`, partial `src/partials/charts.php`, dan `src/assets/js/charts.js` (grafik **Bar/Line Arus Kas Bulanan** & **Doughnut Distribusi Pengeluaran per Kategori**, tombol collapse **Ringkas/Tampilkan**, payload JSON aman `#umcChartData`).
- **Smart Currency Input & Tombol Nominal Cepat (Hari 11):**
  - Preview format Rupiah real-time (`Format: Rp ...`) dan *preset chips* (`10k`/`15k`/`20k`/`25k` kas; `25k`/`50k`/`100k`/`250k` transaksi) di seluruh modal input & edit.
- **Laporan Resmi Siap Cetak / PDF (Hari 12):**
  - Halaman `src/laporan_cetak.php` dengan kop resmi **UKM UMC**, nomor dokumen otomatis (`UMC/KEU/...`), CSS `@media print` A4 (`src/assets/css/print_report.css`), blok tanda tangan Ketua & Bendahara, tombol **Cetak PDF** di navbar, serta audit log `CETAK_LAPORAN`.
- **Sistem Anggaran (Budgeting) & Alert Limit (Hari 13):**
  - Tabel `anggaran_bulanan` (`docs/migrations/004_add_anggaran.sql`), modul `src/includes/anggaran.php`, modal `#modalAnggaran`, dan kartu **Monitoring Realisasi Anggaran** (`src/partials/budget_alerts.php`) dengan progress bar & peringatan otomatis (**Kuning ≥80%**, **Merah >100%**).
- **Smart Finance Insight — Proyeksi Saldo & Deteksi Anomali (Hari 15):**
  - Engine `src/includes/insights.php` (*weighted moving average* proyeksi saldo bulan depan, *burn rate*, estimasi *runway* kas, dan deteksi outlier statistik berbasis Z-score & *leave-one-out ratio*), kartu `#smartInsightSection`, serta badge otomatis **Perlu Review** di tabel transaksi.
- **Bundel Update Database & Panduan Hosting (Hari 17):**
  - Skrip gabungan idempoten `docs/migrations/all_migrations_v1.0.0.sql` dan panduan `docs/PANDUAN_UPDATE_HOSTING.md`.

### Changed (Refaktor & UX)
- **Modularisasi Dashboard (Hari 2):** Memecah `src/index.php` monolitik ke `src/includes/*`, `src/partials/*`, `src/assets/css/dashboard.css`, dan `src/assets/js/dashboard.js`.
- **Responsivitas Mobile & Login UX (Hari 14):** Menambahkan hamburger navbar collapse (`#btnNavbarToggler`, `#umcMainNavbar`), mengekstrak CSS/JS halaman login ke `src/assets/css/login.css` & `src/assets/js/login.js`, memperbaiki feedback timeout/lockout, dan melengkapi atribut aksesibilitas (`aria-label`, `for`/`id`, `:focus-visible`).

### Security (Penguatan Keamanan & QA)
- Eliminasi 100% inline `<script>` & inline event handler di seluruh halaman PHP agar sesuai Content Security Policy (CSP) ketat.
- Proteksi akses langsung (`HTTP 403`) di level Apache (`docker/apache/security.conf`) & `.htaccess` untuk `config/`, `includes/`, `partials/`, dan `setup_users.php`.
- Cakupan pengujian otomatis menyeluruh: **100+ unit & static security tests** (`tests/security_test.php`), pengujian migrasi SQL berurutan (`tests/verify_migrations.sh`), dan E2E smoke test penuh (`tests/smoke_test.sh`) termasuk matriks RBAC `403` 12 aksi Ketua, CSRF tamper guard, konsistensi saldo, dan simulasi lockout brute-force 5x.
