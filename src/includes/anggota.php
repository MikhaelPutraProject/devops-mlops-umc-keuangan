<?php
// src/includes/anggota.php
// Modul Master Data Anggota UKM UMC (CRUD aman untuk Bendahara, read-only untuk Ketua)

/**
 * Daftar divisi standar UKM UMC.
 *
 * @return string[]
 */
function get_list_divisi(): array {
    return [
        'BPH / Pengurus Inti',
        'Jurnalistik',
        'Fotografi',
        'Videografi & Editing',
        'Desain Grafis',
        'Humas & Media Sosial',
        'Umum',
    ];
}

/**
 * Validasi input data master anggota.
 */
function validate_anggota_input(string $nim, string $nama, string $divisi): ?string {
    if (!preg_match('/^[0-9.]{8,25}$/', $nim)) {
        return 'Format NIM anggota tidak valid (gunakan angka dan titik, 8–25 karakter).';
    }
    if ($nama === '' || strlen($nama) > 100) {
        return 'Nama anggota wajib diisi (maksimal 100 karakter).';
    }
    if ($divisi === '' || strlen($divisi) > 60) {
        return 'Divisi anggota wajib diisi (maksimal 60 karakter).';
    }
    return null;
}

/**
 * Ambil daftar master anggota UMC (tahan gagal bila tabel belum dimigrasi di hosting).
 *
 * @return array<int, array<string, mixed>>
 */
function get_daftar_anggota(PDO $pdo, bool $only_active = false): array {
    try {
        $sql = "SELECT id, nim, nama, divisi, status_aktif, created_at FROM anggota";
        if ($only_active) {
            $sql .= " WHERE status_aktif = 1";
        }
        $sql .= " ORDER BY status_aktif DESC, nama ASC";
        return $pdo->query($sql)->fetchAll();
    } catch (PDOException $e) {
        error_log("Anggota Read Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Hitung jumlah anggota aktif terdaftar di master data.
 */
function count_anggota_aktif(PDO $pdo): int {
    try {
        return (int) $pdo->query("SELECT COUNT(*) FROM anggota WHERE status_aktif = 1")->fetchColumn();
    } catch (PDOException $e) {
        error_log("Anggota Count Error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Cek duplikasi NIM pada tabel anggota.
 */
function is_duplicate_anggota_nim(PDO $pdo, string $nim, ?int $exclude_id = null): bool {
    if ($exclude_id !== null && $exclude_id > 0) {
        $stmt = $pdo->prepare("SELECT id FROM anggota WHERE nim = :nim AND id <> :id LIMIT 1");
        $stmt->execute(['nim' => $nim, 'id' => $exclude_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM anggota WHERE nim = :nim LIMIT 1");
        $stmt->execute(['nim' => $nim]);
    }
    return $stmt->fetch() !== false;
}

/**
 * Tangani aksi POST khusus Master Data Anggota (tambah, edit, toggle status, hapus).
 * Mengembalikan true jika aksi merupakan aksi anggota.
 */
function handle_anggota_post(
    PDO $pdo,
    int $user_id,
    string $actor_username,
    string $actor_role,
    string $aksi
): bool {
    if ($aksi === 'tambah_anggota') {
        $nim = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $divisi = trim($_POST['divisi'] ?? 'Umum');
        $status_aktif = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '0' ? 0 : 1;

        $err = validate_anggota_input($nim, $nama, $divisi);
        if ($err !== null) {
            $_SESSION['flash_error'] = $err;
        } elseif (is_duplicate_anggota_nim($pdo, $nim)) {
            $_SESSION['flash_error'] = "Anggota dengan NIM {$nim} sudah terdaftar di master data.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO anggota (nim, nama, divisi, status_aktif) VALUES (:nim, :nama, :divisi, :status)");
                $stmt->execute([
                    'nim'    => $nim,
                    'nama'   => $nama,
                    'divisi' => $divisi,
                    'status' => $status_aktif,
                ]);
                $new_id = (int)$pdo->lastInsertId();
                log_audit(
                    $pdo,
                    $user_id,
                    $actor_username,
                    $actor_role,
                    'TAMBAH_ANGGOTA',
                    'anggota',
                    $new_id > 0 ? $new_id : null,
                    "Tambah master anggota {$nama} ({$nim}) - {$divisi}"
                );
                $_SESSION['flash_sukses'] = "Anggota {$nama} berhasil ditambahkan ke master data!";
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "Anggota dengan NIM {$nim} sudah terdaftar di master data.";
                } else {
                    error_log('Insert Anggota Error: ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Gagal menyimpan data anggota. Pastikan tabel anggota sudah dimigrasi.';
                }
            }
        }
        return true;
    }

    if ($aksi === 'edit_anggota') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $nim = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $divisi = trim($_POST['divisi'] ?? 'Umum');
        $status_aktif = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '0' ? 0 : 1;

        $err = validate_anggota_input($nim, $nama, $divisi);
        if (!$id || $err !== null) {
            $_SESSION['flash_error'] = $err ?? 'Data perubahan anggota tidak valid.';
        } elseif (is_duplicate_anggota_nim($pdo, $nim, (int)$id)) {
            $_SESSION['flash_error'] = "NIM {$nim} sudah digunakan oleh anggota lain.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE anggota SET nim = :nim, nama = :nama, divisi = :divisi, status_aktif = :status WHERE id = :id");
                $stmt->execute([
                    'nim'    => $nim,
                    'nama'   => $nama,
                    'divisi' => $divisi,
                    'status' => $status_aktif,
                    'id'     => $id,
                ]);
                $status_txt = $status_aktif === 1 ? 'Aktif' : 'Nonaktif';
                log_audit(
                    $pdo,
                    $user_id,
                    $actor_username,
                    $actor_role,
                    'EDIT_ANGGOTA',
                    'anggota',
                    (int)$id,
                    "Ubah anggota #{$id}: {$nama} ({$nim}) - {$divisi} [{$status_txt}]"
                );
                $_SESSION['flash_sukses'] = "Data anggota {$nama} berhasil diperbarui!";
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "NIM {$nim} sudah digunakan oleh anggota lain.";
                } else {
                    error_log('Update Anggota Error: ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Gagal memperbarui data anggota.';
                }
            }
        }
        return true;
    }

    if ($aksi === 'hapus_anggota') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $sel = $pdo->prepare("SELECT nim, nama, divisi FROM anggota WHERE id = :id LIMIT 1");
                $sel->execute(['id' => $id]);
                $old = $sel->fetch();

                $stmt = $pdo->prepare("DELETE FROM anggota WHERE id = :id");
                $stmt->execute(['id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $desc = $old
                        ? "Hapus anggota #{$id}: {$old['nama']} ({$old['nim']}) - {$old['divisi']}"
                        : "Hapus anggota #{$id}";
                    log_audit($pdo, $user_id, $actor_username, $actor_role, 'HAPUS_ANGGOTA', 'anggota', (int)$id, $desc);
                }
                $_SESSION['flash_sukses'] = 'Data anggota berhasil dihapus dari master data.';
            } catch (PDOException $e) {
                error_log('Delete Anggota Error: ' . $e->getMessage());
                $_SESSION['flash_error'] = 'Gagal menghapus data anggota.';
            }
        }
        return true;
    }

    return false;
}
