-- Skema Database Sistem Keuangan UMC (Unisbank Media Center)
CREATE DATABASE IF NOT EXISTS db_umc_keuangan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_umc_keuangan;

-- 1. Tabel Users (Khusus Bendahara dan Ketua UKM)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('bendahara', 'ketua') NOT NULL,
    failed_attempts INT DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Pembayaran Uang Kas Anggota UMC
CREATE TABLE IF NOT EXISTS uang_kas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim_anggota VARCHAR(25) NOT NULL,
    nama_anggota VARCHAR(100) NOT NULL,
    bulan_tagihan VARCHAR(20) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL CHECK (nominal > 0),
    tanggal_bayar DATE NOT NULL,
    keterangan VARCHAR(255) DEFAULT '-',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_uang_kas_nim_bulan (nim_anggota, bulan_tagihan),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 3. Tabel Transaksi Umum (Uang Masuk & Uang Keluar UKM UMC)
CREATE TABLE IF NOT EXISTS transaksi_umum (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL CHECK (nominal > 0),
    tanggal DATE NOT NULL,
    deskripsi VARCHAR(255) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Tabel Audit Log Aktivitas (Transparansi & Akuntabilitas Keuangan)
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

-- 5. Tabel Master Data Anggota UKM UMC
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

-- 6. Tabel Anggaran Bulanan (Budgeting & Alert Limit Pengeluaran)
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

-- Data Akun Default:
-- Username: bendahara | Password: PasswordUMC#2026
-- Username: ketua     | Password: PasswordUMC#2026
-- (Hash dibuat menggunakan password_hash('PasswordUMC#2026', PASSWORD_BCRYPT))
INSERT IGNORE INTO users (username, nama_lengkap, password_hash, role) VALUES
('bendahara', 'Bendahara UMC', '$2y$10$gWGY3OjVEJJ9VZ4Gq.OhKe82cdhP0GxqQLByz.7F6SX5mrAaM3YV.', 'bendahara'),
('ketua', 'Ketua UKM UMC', '$2y$10$gWGY3OjVEJJ9VZ4Gq.OhKe82cdhP0GxqQLByz.7F6SX5mrAaM3YV.', 'ketua');

-- Data Awal Master Anggota UMC
INSERT IGNORE INTO anggota (nim, nama, divisi, status_aktif) VALUES
('23.01.53.0001', 'Mikhael Putra Wijaya', 'BPH / Pengurus Inti', 1),
('23.01.53.0011', 'Putri Della Jasiska', 'BPH / Pengurus Inti', 1),
('23.01.53.0025', 'Imam Pandu Samputa', 'Videografi & Editing', 1);
