#!/usr/bin/env bash
set -euo pipefail

DB_CONTAINER="${1:-umc-keuangan-db}"
ROOT_PASS="${MYSQL_ROOT_PASSWORD:-umc_root_change_me}"
TEST_DB="db_umc_migration_verify"

echo "=== Verifying Sequential SQL Migrations (001-004) on ${DB_CONTAINER} ==="

mysql_exec() {
  docker exec -i -e MYSQL_PWD="${ROOT_PASS}" "${DB_CONTAINER}" mysql -u root "$@"
}

# 1. Create clean legacy 3-table schema (simulating original pre-migration hosting DB)
mysql_exec <<SQL
DROP DATABASE IF EXISTS ${TEST_DB};
CREATE DATABASE ${TEST_DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ${TEST_DB};

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('bendahara', 'ketua') NOT NULL,
    failed_attempts INT DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE uang_kas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim_anggota VARCHAR(25) NOT NULL,
    nama_anggota VARCHAR(100) NOT NULL,
    bulan_tagihan VARCHAR(20) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tanggal_bayar DATE NOT NULL,
    keterangan VARCHAR(255) DEFAULT '-',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi_umum (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tanggal DATE NOT NULL,
    deskripsi VARCHAR(255) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (username, nama_lengkap, password_hash, role) VALUES
('bendahara', 'Bendahara UMC', 'hash_placeholder', 'bendahara');
INSERT INTO uang_kas (nim_anggota, nama_anggota, bulan_tagihan, nominal, tanggal_bayar, keterangan, created_by) VALUES
('23.01.53.0001', 'Mikhael Putra Wijaya', 'Januari', 15000, '2026-01-10', 'Lunas', 1);
SQL
echo "[CHECK] Legacy 3-table baseline initialized OK"

# 2. Run migrations 001 -> 004 sequentially
for mig in \
  docs/migrations/001_add_audit_logs.sql \
  docs/migrations/002_unique_uang_kas_nim_bulan.sql \
  docs/migrations/003_add_anggota.sql \
  docs/migrations/004_add_anggaran.sql; do
  echo "[RUN] Applying ${mig}..."
  mysql_exec "${TEST_DB}" < "${mig}"
done
echo "[CHECK] Migrations 001-004 applied sequentially OK"

# 3. Verify idempotent re-run of 001, 003, and 004
for mig in \
  docs/migrations/001_add_audit_logs.sql \
  docs/migrations/003_add_anggota.sql \
  docs/migrations/004_add_anggaran.sql; do
  mysql_exec "${TEST_DB}" < "${mig}"
done
echo "[CHECK] Idempotent re-run of 001, 003, 004 OK"

# 4. Assert expected tables, unique keys, and backfilled anggota row
TABLES="$(mysql_exec -N -B -e "SHOW TABLES FROM ${TEST_DB};")"
for tbl in users uang_kas transaksi_umum audit_logs anggota anggaran_bulanan; do
  grep -qx "${tbl}" <<< "${TABLES}"
done

KAS_KEYS="$(mysql_exec -N -B -e "SHOW INDEX FROM ${TEST_DB}.uang_kas WHERE Key_name = 'uq_uang_kas_nim_bulan';")"
test -n "${KAS_KEYS}"

ANGGARAN_KEYS="$(mysql_exec -N -B -e "SHOW INDEX FROM ${TEST_DB}.anggaran_bulanan WHERE Key_name = 'uq_anggaran_kategori_bulan_tahun';")"
test -n "${ANGGARAN_KEYS}"

BACKFILLED_ANGGOTA="$(mysql_exec -N -B -e "SELECT COUNT(*) FROM ${TEST_DB}.anggota WHERE nim = '23.01.53.0001';")"
test "${BACKFILLED_ANGGOTA}" -eq 1

# 5. Also verify combined all_migrations_v1.0.0.sql runs idempotently twice on a fresh legacy 3-table DB
mysql_exec <<SQL
DROP DATABASE IF EXISTS ${TEST_DB};
CREATE DATABASE ${TEST_DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ${TEST_DB};

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('bendahara', 'ketua') NOT NULL,
    failed_attempts INT DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE uang_kas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim_anggota VARCHAR(25) NOT NULL,
    nama_anggota VARCHAR(100) NOT NULL,
    bulan_tagihan VARCHAR(20) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tanggal_bayar DATE NOT NULL,
    keterangan VARCHAR(255) DEFAULT '-',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi_umum (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tanggal DATE NOT NULL,
    deskripsi VARCHAR(255) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (username, nama_lengkap, password_hash, role) VALUES
('bendahara', 'Bendahara UMC', 'hash_placeholder', 'bendahara');
INSERT INTO uang_kas (nim_anggota, nama_anggota, bulan_tagihan, nominal, tanggal_bayar, keterangan, created_by) VALUES
('23.01.53.0011', 'Putri Della Jasiska', 'Februari', 15000, '2026-02-10', 'Lunas', 1);
SQL

mysql_exec "${TEST_DB}" < docs/migrations/all_migrations_v1.0.0.sql > /dev/null
mysql_exec "${TEST_DB}" < docs/migrations/all_migrations_v1.0.0.sql > /dev/null
BUNDLE_TABLES="$(mysql_exec -N -B -e "SHOW TABLES FROM ${TEST_DB};")"
for tbl in users uang_kas transaksi_umum audit_logs anggota anggaran_bulanan; do
  grep -qx "${tbl}" <<< "${BUNDLE_TABLES}"
done
echo "[CHECK] Combined bundle all_migrations_v1.0.0.sql double-run idempotency OK"

# 6. Clean up temporary verification database
mysql_exec -e "DROP DATABASE IF EXISTS ${TEST_DB};"
echo "=== All Sequential SQL Migration Checks Passed! ==="
