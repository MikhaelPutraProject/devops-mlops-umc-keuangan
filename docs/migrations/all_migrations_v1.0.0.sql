-- =============================================================================
-- Bundel Update Struktur Database — UMC Keuangan v1.0.0
-- =============================================================================
-- Tujuan : Memperbarui database MySQL/MariaDB yang sudah berjalan di hosting
--          (dari skema 3-tabel awal ke skema lengkap v1.0.0 — 6 tabel).
-- Sifat  : IDEMPOTEN & NON-DESTRUKTIF (tidak menghapus data lama).
-- Cara   : Pilih database produksi di phpMyAdmin -> tab SQL / Import -> Go.
--
-- PENTING (Sebelum menjalankan):
-- 1. Backup database terlebih dahulu (tombol "Backup DB" atau phpMyAdmin Export).
-- 2. Pastikan tidak ada baris duplikat pada uang_kas dengan query berikut:
--      SELECT nim_anggota, bulan_tagihan, COUNT(*) AS jumlah
--      FROM uang_kas
--      GROUP BY nim_anggota, bulan_tagihan
--      HAVING COUNT(*) > 1;
-- =============================================================================

-- 1. Migrasi 001: Tabel Audit Log Aktivitas
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    username VARCHAR(50) NOT NULL,
    role VARCHAR(20) NOT NULL,
    aksi VARCHAR(50) NOT NULL,
    entitas VARCHAR(50) NOT NULL,
    entitas_id INT DEFAULT NULL,
    detail VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created_at (created_at),
    INDEX idx_audit_aksi (aksi),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 2. Migrasi 002 (Idempoten): Unique Key Anti-Duplikasi Kas (NIM + Bulan)
SET @umc_has_uq_kas := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'uang_kas'
      AND INDEX_NAME = 'uq_uang_kas_nim_bulan'
);
SET @umc_sql_uq_kas := IF(
    @umc_has_uq_kas = 0,
    'ALTER TABLE uang_kas ADD UNIQUE KEY uq_uang_kas_nim_bulan (nim_anggota, bulan_tagihan)',
    'SELECT ''[SKIP] uq_uang_kas_nim_bulan sudah ada'' AS info'
);
PREPARE umc_stmt_uq_kas FROM @umc_sql_uq_kas;
EXECUTE umc_stmt_uq_kas;
DEALLOCATE PREPARE umc_stmt_uq_kas;

-- 3. Migrasi 003: Tabel Master Data Anggota UKM UMC + Backfill Otomatis dari uang_kas
CREATE TABLE IF NOT EXISTS anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(25) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    divisi VARCHAR(60) NOT NULL DEFAULT 'Umum',
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_anggota_status (status_aktif),
    INDEX idx_anggota_nama (nama)
) ENGINE=InnoDB;

INSERT IGNORE INTO anggota (nim, nama, divisi, status_aktif)
SELECT DISTINCT nim_anggota, nama_anggota, 'Umum', 1
FROM uang_kas;

-- 4. Migrasi 004: Tabel Anggaran Bulanan (Budgeting & Alert Limit Pengeluaran)
CREATE TABLE IF NOT EXISTS anggaran_bulanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori VARCHAR(50) NOT NULL,
    bulan VARCHAR(20) NOT NULL,
    tahun SMALLINT NOT NULL,
    batas_nominal DECIMAL(12,2) NOT NULL CHECK (batas_nominal > 0),
    catatan VARCHAR(255) DEFAULT '-',
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_anggaran_kategori_bulan_tahun (kategori, bulan, tahun),
    INDEX idx_anggaran_periode (tahun, bulan),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
