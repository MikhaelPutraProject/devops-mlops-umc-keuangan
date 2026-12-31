<?php
// src/includes/analytics.php
// Modul agregasi data analitik keuangan untuk visualisasi grafik Chart.js

/**
 * Bangun seri data arus kas 12 bulan (Uang Kas, Uang Masuk, Uang Keluar, dan Arus Bersih).
 *
 * @param array<int, array<string, mixed>> $kas_rows  Baris agregasi uang_kas (bulan_tagihan, total_nominal)
 * @param array<int, array<string, mixed>> $trx_rows  Baris agregasi transaksi_umum (bulan_num, jenis, total_nominal)
 * @param string[] $list_bulan
 * @return array{labels: string[], full_labels: string[], kas: float[], masuk: float[], keluar: float[], net: float[]}
 */
function build_monthly_cashflow_series(array $kas_rows, array $trx_rows, array $list_bulan): array {
    $kas_map = [];
    foreach ($kas_rows as $row) {
        $bulan = (string)($row['bulan_tagihan'] ?? '');
        if ($bulan !== '') {
            $kas_map[$bulan] = (float)($row['total_nominal'] ?? 0);
        }
    }

    $masuk_map = [];
    $keluar_map = [];
    foreach ($trx_rows as $row) {
        $m = (int)($row['bulan_num'] ?? 0);
        if ($m < 1 || $m > 12) {
            continue;
        }
        $jenis = (string)($row['jenis'] ?? '');
        $val = (float)($row['total_nominal'] ?? 0);
        if ($jenis === 'masuk') {
            $masuk_map[$m] = ($masuk_map[$m] ?? 0.0) + $val;
        } elseif ($jenis === 'keluar') {
            $keluar_map[$m] = ($keluar_map[$m] ?? 0.0) + $val;
        }
    }

    $labels = [];
    $full_labels = [];
    $kas = [];
    $masuk = [];
    $keluar = [];
    $net = [];

    foreach ($list_bulan as $idx => $bulan) {
        $m = $idx + 1;
        $k = $kas_map[$bulan] ?? 0.0;
        $in = $masuk_map[$m] ?? 0.0;
        $out = $keluar_map[$m] ?? 0.0;

        $labels[] = substr($bulan, 0, 3);
        $full_labels[] = $bulan;
        $kas[] = round($k, 2);
        $masuk[] = round($in, 2);
        $keluar[] = round($out, 2);
        $net[] = round(($k + $in) - $out, 2);
    }

    return [
        'labels'      => $labels,
        'full_labels' => $full_labels,
        'kas'         => $kas,
        'masuk'       => $masuk,
        'keluar'      => $keluar,
        'net'         => $net,
    ];
}

/**
 * Bangun komposisi pengeluaran per kategori (maksimal N irisan, sisanya digabung ke 'Lainnya').
 *
 * @param array<int, array<string, mixed>> $rows Baris agregasi (kategori, total_nominal, jumlah_transaksi)
 * @return array{labels: string[], values: float[], counts: int[], total: float}
 */
function build_expense_category_breakdown(array $rows, int $max_slices = 6): array {
    $safe_max = max(2, $max_slices);
    $normalized = [];

    foreach ($rows as $row) {
        $kat = trim((string)($row['kategori'] ?? ''));
        $val = (float)($row['total_nominal'] ?? 0);
        $cnt = (int)($row['jumlah_transaksi'] ?? 1);
        if ($kat === '' || $val <= 0) {
            continue;
        }
        $normalized[] = [
            'kategori' => $kat,
            'total'    => $val,
            'count'    => $cnt,
        ];
    }

    usort($normalized, static function (array $a, array $b): int {
        return $b['total'] <=> $a['total'];
    });

    $labels = [];
    $values = [];
    $counts = [];
    $total = 0.0;

    if (count($normalized) > $safe_max) {
        $top = array_slice($normalized, 0, $safe_max - 1);
        $rest = array_slice($normalized, $safe_max - 1);

        foreach ($top as $item) {
            $labels[] = $item['kategori'];
            $values[] = round($item['total'], 2);
            $counts[] = $item['count'];
            $total += $item['total'];
        }

        $other_val = 0.0;
        $other_cnt = 0;
        foreach ($rest as $item) {
            $other_val += $item['total'];
            $other_cnt += $item['count'];
        }
        if ($other_val > 0) {
            $labels[] = 'Lainnya';
            $values[] = round($other_val, 2);
            $counts[] = $other_cnt;
            $total += $other_val;
        }
    } else {
        foreach ($normalized as $item) {
            $labels[] = $item['kategori'];
            $values[] = round($item['total'], 2);
            $counts[] = $item['count'];
            $total += $item['total'];
        }
    }

    return [
        'labels' => $labels,
        'values' => $values,
        'counts' => $counts,
        'total'  => round($total, 2),
    ];
}

/**
 * Ambil seluruh payload analitik dashboard (mendukung filter rentang tanggal aktif).
 *
 * @param string[] $list_bulan
 * @return array{monthly: array<string, mixed>, expense_categories: array<string, mixed>, has_data: bool, period_label: string}
 */
function get_dashboard_analytics(
    PDO $pdo,
    array $list_bulan,
    string $tanggal_dari = '',
    string $tanggal_sampai = ''
): array {
    $kas_where = ' WHERE 1=1';
    $kas_params = [];
    if ($tanggal_dari !== '') {
        $kas_where .= ' AND tanggal_bayar >= :dari';
        $kas_params['dari'] = $tanggal_dari;
    }
    if ($tanggal_sampai !== '') {
        $kas_where .= ' AND tanggal_bayar <= :sampai';
        $kas_params['sampai'] = $tanggal_sampai;
    }

    $stmtKas = $pdo->prepare(
        "SELECT bulan_tagihan, COALESCE(SUM(nominal), 0) AS total_nominal
         FROM uang_kas{$kas_where}
         GROUP BY bulan_tagihan"
    );
    $stmtKas->execute($kas_params);
    $kas_rows = $stmtKas->fetchAll();

    $trx_where = ' WHERE 1=1';
    $trx_params = [];
    if ($tanggal_dari !== '') {
        $trx_where .= ' AND tanggal >= :dari';
        $trx_params['dari'] = $tanggal_dari;
    }
    if ($tanggal_sampai !== '') {
        $trx_where .= ' AND tanggal <= :sampai';
        $trx_params['sampai'] = $tanggal_sampai;
    }

    $stmtTrx = $pdo->prepare(
        "SELECT MONTH(tanggal) AS bulan_num, jenis, COALESCE(SUM(nominal), 0) AS total_nominal
         FROM transaksi_umum{$trx_where}
         GROUP BY MONTH(tanggal), jenis"
    );
    $stmtTrx->execute($trx_params);
    $trx_rows = $stmtTrx->fetchAll();

    $stmtExp = $pdo->prepare(
        "SELECT kategori, COUNT(*) AS jumlah_transaksi, COALESCE(SUM(nominal), 0) AS total_nominal
         FROM transaksi_umum{$trx_where} AND jenis = 'keluar'
         GROUP BY kategori
         ORDER BY total_nominal DESC"
    );
    $stmtExp->execute($trx_params);
    $exp_rows = $stmtExp->fetchAll();

    $monthly = build_monthly_cashflow_series($kas_rows, $trx_rows, $list_bulan);
    $expense_categories = build_expense_category_breakdown($exp_rows, 6);

    $total_activity = array_sum($monthly['kas']) + array_sum($monthly['masuk']) + array_sum($monthly['keluar']);
    $period_label = ($tanggal_dari !== '' || $tanggal_sampai !== '')
        ? ($tanggal_dari !== '' ? $tanggal_dari : 'Awal') . ' s/d ' . ($tanggal_sampai !== '' ? $tanggal_sampai : 'Sekarang')
        : 'Seluruh Periode';

    return [
        'monthly'            => $monthly,
        'expense_categories' => $expense_categories,
        'has_data'           => $total_activity > 0,
        'period_label'       => $period_label,
    ];
}
