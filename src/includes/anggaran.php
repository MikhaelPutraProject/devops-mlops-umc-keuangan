<?php
// src/includes/anggaran.php
// Modul Manajemen Anggaran Bulanan (Budgeting), Kalkulasi Realisasi, & Alert Limit Pengeluaran

/**
 * Validasi input data anggaran bulanan sebelum disimpan.
 *
 * @param string[] $list_bulan
 */
function validate_anggaran_input(
    string $kategori,
    string $bulan,
    int $tahun,
    float $batas_nominal,
    array $list_bulan
): ?string {
    $kat = trim($kategori);
    if ($kat === '' || strlen($kat) > 50) {
        return 'Kategori anggaran wajib diisi (maksimal 50 karakter).';
    }
    if (!in_array($bulan, $list_bulan, true)) {
        return 'Bulan anggaran tidak valid.';
    }
    if ($tahun < 2020 || $tahun > 2100) {
        return 'Tahun anggaran harus berada di antara 2020 dan 2100.';
    }
    if ($batas_nominal <= 0) {
        return 'Batas nominal anggaran harus lebih besar dari Rp 0.';
    }
    return null;
}

/**
 * Evaluasi status realisasi anggaran terhadap pagu batas (Aman < 80%, Waspada 80-100%, Melebihi > 100%).
 *
 * @return array{persen: float, bar_width: float, sisa: float, level: string, label: string, bar_class: string, badge_class: string}
 */
function evaluate_budget_status(float $realisasi, float $batas_nominal): array {
    $safe_realisasi = max(0.0, $realisasi);
    $persen = $batas_nominal > 0 ? round(($safe_realisasi / $batas_nominal) * 100, 1) : 0.0;
    $sisa = round($batas_nominal - $safe_realisasi, 2);
    $bar_width = min(100.0, max(0.0, $persen));

    if ($batas_nominal > 0 && $safe_realisasi > $batas_nominal) {
        return [
            'persen'      => $persen,
            'bar_width'   => 100.0,
            'sisa'        => $sisa,
            'level'       => 'melebihi',
            'label'       => 'Melebihi Limit',
            'bar_class'   => 'bg-danger',
            'badge_class' => 'bg-danger bg-opacity-25 text-danger',
        ];
    }

    if ($persen >= 80.0) {
        return [
            'persen'      => $persen,
            'bar_width'   => $bar_width,
            'sisa'        => $sisa,
            'level'       => 'peringatan',
            'label'       => 'Waspada (≥80%)',
            'bar_class'   => 'bg-warning',
            'badge_class' => 'bg-warning bg-opacity-25 text-warning',
        ];
    }

    return [
        'persen'      => $persen,
        'bar_width'   => $bar_width,
        'sisa'        => $sisa,
        'level'       => 'aman',
        'label'       => 'Aman',
        'bar_class'   => 'bg-success',
        'badge_class' => 'bg-success bg-opacity-25 text-success',
    ];
}

/**
 * Cocokkan daftar anggaran bulanan dengan total pengeluaran aktual per kategori, bulan, & tahun.
 *
 * @param array<int, array<string, mixed>> $anggaran_rows
 * @param array<int, array<string, mixed>> $pengeluaran_rows
 * @param string[] $list_bulan
 * @return array{items: array<int, array<string, mixed>>, summary: array<string, mixed>}
 */
function build_budget_monitoring_items(
    array $anggaran_rows,
    array $pengeluaran_rows,
    array $list_bulan
): array {
    $month_to_num = [];
    foreach ($list_bulan as $idx => $nama_bulan) {
        $month_to_num[$nama_bulan] = $idx + 1;
    }

    $expense_map = [];
    foreach ($pengeluaran_rows as $row) {
        $kat_key = strtolower(trim((string)($row['kategori'] ?? '')));
        $m = (int)($row['bulan_num'] ?? 0);
        $y = (int)($row['tahun'] ?? 0);
        if ($kat_key === '' || $m < 1 || $m > 12 || $y <= 0) {
            continue;
        }
        $key = "{$kat_key}|{$m}|{$y}";
        $expense_map[$key] = ($expense_map[$key] ?? 0.0) + (float)($row['total_nominal'] ?? 0);
    }

    $items = [];
    $total_anggaran = 0.0;
    $total_realisasi = 0.0;
    $count_aman = 0;
    $count_peringatan = 0;
    $count_melebihi = 0;

    foreach ($anggaran_rows as $ag) {
        $kategori = trim((string)($ag['kategori'] ?? ''));
        $bulan = (string)($ag['bulan'] ?? '');
        $tahun = (int)($ag['tahun'] ?? 0);
        $batas = (float)($ag['batas_nominal'] ?? 0);
        $m_num = $month_to_num[$bulan] ?? 0;
        $key = strtolower($kategori) . "|{$m_num}|{$tahun}";
        $realisasi = round($expense_map[$key] ?? 0.0, 2);

        $eval = evaluate_budget_status($realisasi, $batas);
        $total_anggaran += $batas;
        $total_realisasi += $realisasi;

        if ($eval['level'] === 'melebihi') {
            $count_melebihi++;
        } elseif ($eval['level'] === 'peringatan') {
            $count_peringatan++;
        } else {
            $count_aman++;
        }

        $items[] = [
            'id'            => (int)($ag['id'] ?? 0),
            'kategori'      => $kategori,
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'batas_nominal' => $batas,
            'catatan'       => (string)($ag['catatan'] ?? '-'),
            'realisasi'     => $realisasi,
            'persen'        => $eval['persen'],
            'bar_width'     => $eval['bar_width'],
            'sisa'          => $eval['sisa'],
            'level'         => $eval['level'],
            'label'         => $eval['label'],
            'bar_class'     => $eval['bar_class'],
            'badge_class'   => $eval['badge_class'],
        ];
    }

    $severity = ['melebihi' => 3, 'peringatan' => 2, 'aman' => 1];
    usort($items, static function (array $a, array $b) use ($severity): int {
        $sa = $severity[$a['level']] ?? 0;
        $sb = $severity[$b['level']] ?? 0;
        if ($sa !== $sb) {
            return $sb <=> $sa;
        }
        return $b['persen'] <=> $a['persen'];
    });

    return [
        'items'   => $items,
        'summary' => [
            'total_anggaran'   => round($total_anggaran, 2),
            'total_realisasi'  => round($total_realisasi, 2),
            'count_total'      => count($items),
            'count_aman'       => $count_aman,
            'count_peringatan' => $count_peringatan,
            'count_melebihi'   => $count_melebihi,
        ],
    ];
}

/**
 * Ambil seluruh daftar anggaran bulanan (tahan gagal jika tabel belum dimigrasi).
 *
 * @return array<int, array<string, mixed>>
 */
function get_daftar_anggaran(PDO $pdo): array {
    try {
        $stmt = $pdo->query(
            "SELECT id, kategori, bulan, tahun, batas_nominal, catatan, created_at, updated_at
             FROM anggaran_bulanan
             ORDER BY tahun DESC, FIELD(bulan, 'Desember','November','Oktober','September','Agustus','Juli','Juni','Mei','April','Maret','Februari','Januari'), kategori ASC"
        );
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Anggaran Read Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Ambil data monitoring realisasi anggaran bulanan terhadap transaksi pengeluaran aktual.
 *
 * @param string[] $list_bulan
 * @return array{items: array<int, array<string, mixed>>, summary: array<string, mixed>}
 */
function get_budget_monitoring(PDO $pdo, array $list_bulan): array {
    $anggaran_rows = get_daftar_anggaran($pdo);
    if (empty($anggaran_rows)) {
        return build_budget_monitoring_items([], [], $list_bulan);
    }

    try {
        $stmt = $pdo->query(
            "SELECT kategori, MONTH(tanggal) AS bulan_num, YEAR(tanggal) AS tahun, COALESCE(SUM(nominal), 0) AS total_nominal
             FROM transaksi_umum
             WHERE jenis = 'keluar'
             GROUP BY kategori, MONTH(tanggal), YEAR(tanggal)"
        );
        $pengeluaran_rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Anggaran Expense Read Error: " . $e->getMessage());
        $pengeluaran_rows = [];
    }

    return build_budget_monitoring_items($anggaran_rows, $pengeluaran_rows, $list_bulan);
}

/**
 * Tangani aksi POST CRUD Anggaran Bulanan (khusus Bendahara).
 * Mengembalikan true jika aksi merupakan aksi anggaran dan telah diproses.
 *
 * @param string[] $list_bulan
 */
function handle_anggaran_post(
    PDO $pdo,
    int $user_id,
    string $actor_username,
    string $actor_role,
    string $aksi,
    array $list_bulan
): bool {
    if ($aksi === 'tambah_anggaran') {
        $kategori = trim((string)($_POST['kategori'] ?? ''));
        $bulan = trim((string)($_POST['bulan'] ?? ''));
        $tahun = (int)($_POST['tahun'] ?? date('Y'));
        $batas_raw = filter_var($_POST['batas_nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $batas = ($batas_raw !== false) ? (float)$batas_raw : 0.0;
        $catatan = trim((string)($_POST['catatan'] ?? ''));
        if ($catatan === '') {
            $catatan = '-';
        }

        $err = validate_anggaran_input($kategori, $bulan, $tahun, $batas, $list_bulan);
        if ($err !== null) {
            $_SESSION['flash_error'] = $err;
            return true;
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO anggaran_bulanan (kategori, bulan, tahun, batas_nominal, catatan, created_by)
                 VALUES (:kat, :bulan, :tahun, :batas, :catatan, :uid)"
            );
            $stmt->execute([
                'kat'     => $kategori,
                'bulan'   => $bulan,
                'tahun'   => $tahun,
                'batas'   => $batas,
                'catatan' => $catatan,
                'uid'     => $user_id,
            ]);
            $new_id = (int)$pdo->lastInsertId();
            log_audit(
                $pdo,
                $user_id,
                $actor_username,
                $actor_role,
                'TAMBAH_ANGGARAN',
                'anggaran_bulanan',
                $new_id > 0 ? $new_id : null,
                "Tambah pagu {$kategori} ({$bulan} {$tahun}) sebesar " . format_rupiah($batas)
            );
            $_SESSION['flash_sukses'] = "Anggaran kategori {$kategori} ({$bulan} {$tahun}) berhasil disimpan!";
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if ($e->getCode() === '23000' || $code === 1062) {
                $_SESSION['flash_error'] = "Anggaran untuk kategori {$kategori} pada {$bulan} {$tahun} sudah ada. Silakan edit pagu yang ada.";
            } else {
                error_log("Tambah Anggaran Error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Gagal menyimpan anggaran. Pastikan migrasi database 004 sudah dijalankan.';
            }
        }
        return true;
    }

    if ($aksi === 'edit_anggaran') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $kategori = trim((string)($_POST['kategori'] ?? ''));
        $bulan = trim((string)($_POST['bulan'] ?? ''));
        $tahun = (int)($_POST['tahun'] ?? date('Y'));
        $batas_raw = filter_var($_POST['batas_nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $batas = ($batas_raw !== false) ? (float)$batas_raw : 0.0;
        $catatan = trim((string)($_POST['catatan'] ?? ''));
        if ($catatan === '') {
            $catatan = '-';
        }

        $err = validate_anggaran_input($kategori, $bulan, $tahun, $batas, $list_bulan);
        if (!$id || $err !== null) {
            $_SESSION['flash_error'] = $err ?? 'Data perubahan anggaran tidak valid.';
            return true;
        }

        try {
            $stmt = $pdo->prepare(
                "UPDATE anggaran_bulanan
                 SET kategori = :kat, bulan = :bulan, tahun = :tahun, batas_nominal = :batas, catatan = :catatan
                 WHERE id = :id"
            );
            $stmt->execute([
                'kat'     => $kategori,
                'bulan'   => $bulan,
                'tahun'   => $tahun,
                'batas'   => $batas,
                'catatan' => $catatan,
                'id'      => $id,
            ]);
            log_audit(
                $pdo,
                $user_id,
                $actor_username,
                $actor_role,
                'EDIT_ANGGARAN',
                'anggaran_bulanan',
                (int)$id,
                "Ubah pagu #{$id}: {$kategori} ({$bulan} {$tahun}) menjadi " . format_rupiah($batas)
            );
            $_SESSION['flash_sukses'] = "Anggaran kategori {$kategori} ({$bulan} {$tahun}) berhasil diperbarui!";
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if ($e->getCode() === '23000' || $code === 1062) {
                $_SESSION['flash_error'] = "Kombinasi kategori {$kategori} ({$bulan} {$tahun}) sudah digunakan anggaran lain.";
            } else {
                error_log("Edit Anggaran Error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Gagal memperbarui data anggaran.';
            }
        }
        return true;
    }

    if ($aksi === 'hapus_anggaran') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION['flash_error'] = 'ID anggaran yang akan dihapus tidak valid.';
            return true;
        }

        try {
            $sel = $pdo->prepare("SELECT kategori, bulan, tahun, batas_nominal FROM anggaran_bulanan WHERE id = :id LIMIT 1");
            $sel->execute(['id' => $id]);
            $old = $sel->fetch();

            $stmt = $pdo->prepare("DELETE FROM anggaran_bulanan WHERE id = :id");
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) {
                $desc = $old
                    ? "Hapus pagu #{$id}: {$old['kategori']} ({$old['bulan']} {$old['tahun']}) " . format_rupiah((float)$old['batas_nominal'])
                    : "Hapus pagu #{$id}";
                log_audit($pdo, $user_id, $actor_username, $actor_role, 'HAPUS_ANGGARAN', 'anggaran_bulanan', (int)$id, $desc);
            }
            $_SESSION['flash_sukses'] = 'Data anggaran bulanan berhasil dihapus.';
        } catch (PDOException $e) {
            error_log("Hapus Anggaran Error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal menghapus data anggaran.';
        }
        return true;
    }

    return false;
}
