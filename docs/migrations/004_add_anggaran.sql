-- Migrasi 004: Tambah tabel anggaran_bulanan (Sistem Budgeting & Alert Limit UKM UMC)
-- Aman dijalankan pada database produksi yang sudah berjalan (idempoten).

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
