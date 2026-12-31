-- Migrasi 003: Tambah tabel master data anggota UKM UMC
-- Aman dijalankan pada database produksi yang sudah berjalan (idempoten).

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

-- Sinkronkan otomatis NIM & nama yang sudah pernah tercatat di tabel uang_kas (opsional & aman)
INSERT IGNORE INTO anggota (nim, nama, divisi, status_aktif)
SELECT DISTINCT nim_anggota, nama_anggota, 'Umum', 1
FROM uang_kas;
