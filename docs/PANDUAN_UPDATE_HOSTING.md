# Panduan Update Aman ke Hosting Produksi (`v1.0.0`)

Panduan ini disusun khusus untuk memperbarui sistem **UMC Keuangan** yang **sudah berjalan di hosting** (`https://umcproject.web.id/umc-keuangan`) tanpa memindahkan server dan tanpa menghapus data lama.

---

## 1. Backup Data Produksi Terlebih Dahulu
1. Login sebagai **Bendahara** lalu klik tombol **Backup DB** di navbar (atau gunakan **Export** di phpMyAdmin hosting).
2. Simpan file `.sql` hasil backup di komputer Anda sebagai cadangan.

## 2. Cek Potensi Duplikat Uang Kas Lama (Opsional tapi Disarankan)
Buka phpMyAdmin hosting, pilih database produksi, lalu jalankan query berikut di tab **SQL**:
```sql
SELECT nim_anggota, bulan_tagihan, COUNT(*) AS jumlah
FROM uang_kas
GROUP BY nim_anggota, bulan_tagihan
HAVING COUNT(*) > 1;
```
- Jika hasilnya **kosong (0 baris)** → langsung lanjut ke Langkah 3.
- Jika ada baris duplikat lama → rapikan/hapus duplikatnya terlebih dahulu agar kunci unik anti-duplikasi dapat aktif dengan mulus.

## 3. Jalankan Skrip Update Tabel Database (Sekali Saja)
Import atau jalankan isi file **[`docs/migrations/all_migrations_v1.0.0.sql`](migrations/all_migrations_v1.0.0.sql)** di phpMyAdmin hosting.
Skrip ini bersifat **idempoten & non-destruktif** (aman meski dijalankan ulang):
- Menambah tabel `audit_logs` (Audit Log Aktivitas)
- Menambah unique index `uq_uang_kas_nim_bulan` (Anti-Duplikasi Kas)
- Menambah tabel `anggota` & menyalin otomatis NIM/nama anggota lama dari `uang_kas`
- Menambah tabel `anggaran_bulanan` (Budgeting & Alert Limit)

## 4. Upload Pembaruan Kode Aplikasi (`src/`)
Upload isi folder `src/` versi `v1.0.0` ke direktori web hosting Anda (`public_html/umc-keuangan` atau sesuai struktur hosting):
- **Pastikan file `.env` produksi di server TIDAK tertimpa.**
- Pastikan file `.htaccess` di `src/config/`, `src/includes/`, dan `src/partials/` ikut ter-upload agar folder internal tetap memblokir akses langsung (`HTTP 403`).
- Pastikan `ALLOW_SETUP_USERS=false` di `.env` produksi (dan hapus/batasi `setup_users.php` jika diperlukan).

## 5. Daftar Verifikasi Cepat Pasca-Update
- [ ] Buka `/health.php` → memastikan respon `{"status":"ok","database":"connected","version":"1.0.0",...}`.
- [ ] Buka `/includes/helpers.php` & `/config/database.php` → memastikan respon `403 Forbidden`.
- [ ] Login sebagai **Bendahara** & **Ketua** → memastikan dashboard, grafik **Chart.js**, **Monitoring Anggaran**, dan **Smart Finance Insight** tampil normal.
- [ ] Uji **Export Excel (Terfilter)** dan tombol **Cetak PDF** (`laporan_cetak.php`).
- [ ] Cek modal **Audit Log** untuk memastikan seluruh aktivitas tercatat rapi.
