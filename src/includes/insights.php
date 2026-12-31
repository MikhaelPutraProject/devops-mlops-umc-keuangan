<?php
// src/includes/insights.php
// Modul MLOps/Analitik Ringan: Proyeksi Saldo (Weighted Moving Average), Runway Kas, & Deteksi Anomali Pengeluaran

/**
 * Hitung proyeksi arus kas bulan depan (Weighted Moving Average) & estimasi runway kas.
 *
 * @param array{labels?: string[], full_labels?: string[], kas?: float[], masuk?: float[], keluar?: float[], net?: float[]} $monthly_series
 * @return array{
 *   active_months: int,
 *   projected_inflow: float,
 *   projected_outflow: float,
 *   projected_net: float,
 *   projected_next_balance: float,
 *   burn_rate: float,
 *   runway_months: float|null,
 *   trend: string,
 *   trend_label: string
 * }
 */
function compute_weighted_cashflow_forecast(array $monthly_series, float $saldo_akhir): array {
    $kas = $monthly_series['kas'] ?? [];
    $masuk = $monthly_series['masuk'] ?? [];
    $keluar = $monthly_series['keluar'] ?? [];
    $count = max(count($kas), count($masuk), count($keluar));

    $active = [];
    for ($i = 0; $i < $count; $i++) {
        $inflow = (float)($kas[$i] ?? 0) + (float)($masuk[$i] ?? 0);
        $outflow = (float)($keluar[$i] ?? 0);
        if ($inflow > 0.0 || $outflow > 0.0) {
            $active[] = [
                'inflow'  => $inflow,
                'outflow' => $outflow,
                'net'     => $inflow - $outflow,
            ];
        }
    }

    $n = count($active);
    if ($n === 0) {
        return [
            'active_months'          => 0,
            'projected_inflow'       => 0.0,
            'projected_outflow'      => 0.0,
            'projected_net'          => 0.0,
            'projected_next_balance' => round($saldo_akhir, 2),
            'burn_rate'              => 0.0,
            'runway_months'          => null,
            'trend'                  => 'stabil',
            'trend_label'            => 'Belum Ada Tren',
        ];
    }

    $weight_sum = 0.0;
    $w_inflow = 0.0;
    $w_outflow = 0.0;
    foreach ($active as $idx => $pt) {
        $w = (float)($idx + 1); // Bulan aktif lebih baru mendapat bobot linier lebih besar
        $weight_sum += $w;
        $w_inflow += $pt['inflow'] * $w;
        $w_outflow += $pt['outflow'] * $w;
    }

    $proj_inflow = round($w_inflow / $weight_sum, 2);
    $proj_outflow = round($w_outflow / $weight_sum, 2);
    $proj_net = round($proj_inflow - $proj_outflow, 2);
    $proj_next = round($saldo_akhir + $proj_net, 2);

    $runway = null;
    if ($proj_outflow > 0.0) {
        $runway = $saldo_akhir > 0.0 ? round($saldo_akhir / $proj_outflow, 1) : 0.0;
    }

    if ($proj_net > 0.0) {
        $trend = 'surplus';
        $trend_label = 'Tren Surplus';
    } elseif ($proj_net < 0.0) {
        $trend = 'defisit';
        $trend_label = 'Tren Defisit';
    } else {
        $trend = 'stabil';
        $trend_label = 'Arus Stabil';
    }

    return [
        'active_months'          => $n,
        'projected_inflow'       => $proj_inflow,
        'projected_outflow'      => $proj_outflow,
        'projected_net'          => $proj_net,
        'projected_next_balance' => $proj_next,
        'burn_rate'              => $proj_outflow,
        'runway_months'          => $runway,
        'trend'                  => $trend,
        'trend_label'            => $trend_label,
    ];
}

/**
 * Deteksi transaksi pengeluaran anomali menggunakan Z-score & rasio rata-rata leave-one-out
 * (per kategori maupun global) agar outlier ekstrem tidak menyamarkan baseline-nya sendiri.
 *
 * @param array<int, array<string, mixed>> $expense_rows Baris transaksi keluar (id, kategori, nominal, tanggal, deskripsi)
 * @return array{
 *   anomalies: array<int, array<string, mixed>>,
 *   anomaly_ids: array<int, string>,
 *   stats: array{count: int, mean: float, std_dev: float}
 * }
 */
function detect_expense_anomalies(
    array $expense_rows,
    float $z_threshold = 2.0,
    float $ratio_threshold = 2.2
): array {
    $rows = [];
    foreach ($expense_rows as $r) {
        $nom = (float)($r['nominal'] ?? 0);
        if ($nom <= 0.0) {
            continue;
        }
        $rows[] = [
            'id'        => (int)($r['id'] ?? 0),
            'kategori'  => trim((string)($r['kategori'] ?? 'Lainnya')),
            'nominal'   => $nom,
            'tanggal'   => (string)($r['tanggal'] ?? ''),
            'deskripsi' => trim((string)($r['deskripsi'] ?? '')),
        ];
    }

    $n = count($rows);
    if ($n === 0) {
        return [
            'anomalies'   => [],
            'anomaly_ids' => [],
            'stats'       => ['count' => 0, 'mean' => 0.0, 'std_dev' => 0.0],
        ];
    }

    $global_sum = 0.0;
    $cat_totals = [];
    $cat_counts = [];
    foreach ($rows as $r) {
        $global_sum += $r['nominal'];
        $ck = strtolower($r['kategori']);
        $cat_totals[$ck] = ($cat_totals[$ck] ?? 0.0) + $r['nominal'];
        $cat_counts[$ck] = ($cat_counts[$ck] ?? 0) + 1;
    }

    $mean = $global_sum / $n;
    $var_sum = 0.0;
    foreach ($rows as $r) {
        $diff = $r['nominal'] - $mean;
        $var_sum += $diff * $diff;
    }
    $std_dev = sqrt($var_sum / $n);

    $anomalies = [];
    $anomaly_ids = [];
    $global_ratio_threshold = $ratio_threshold + 0.3;

    foreach ($rows as $r) {
        $nom = $r['nominal'];
        $ck = strtolower($r['kategori']);
        $z_score = ($n >= 3 && $std_dev > 0.0) ? (($nom - $mean) / $std_dev) : 0.0;

        $cat_ratio = 0.0;
        if (($cat_counts[$ck] ?? 0) >= 3) {
            $other_cat_avg = ($cat_totals[$ck] - $nom) / ($cat_counts[$ck] - 1);
            if ($other_cat_avg > 0.0) {
                $cat_ratio = $nom / $other_cat_avg;
            }
        }

        $global_loo_ratio = 0.0;
        if ($n >= 4) {
            $other_global_avg = ($global_sum - $nom) / ($n - 1);
            if ($other_global_avg > 0.0) {
                $global_loo_ratio = $nom / $other_global_avg;
            }
        }

        $reason = '';
        $score = 0.0;

        if ($cat_ratio >= $ratio_threshold) {
            $reason = number_format($cat_ratio, 1) . 'x rata-rata kategori';
            $score = $cat_ratio;
        } elseif ($z_score >= $z_threshold) {
            $reason = 'Outlier statistik (Z=' . number_format($z_score, 1) . 'σ)';
            $score = $z_score;
        } elseif ($global_loo_ratio >= $global_ratio_threshold) {
            $reason = number_format($global_loo_ratio, 1) . 'x rata-rata pengeluaran';
            $score = $global_loo_ratio;
        }

        if ($reason !== '') {
            $anomalies[] = [
                'id'        => $r['id'],
                'kategori'  => $r['kategori'],
                'nominal'   => $nom,
                'tanggal'   => $r['tanggal'],
                'deskripsi' => $r['deskripsi'],
                'z_score'   => round($z_score, 2),
                'ratio'     => round(max($cat_ratio, $global_loo_ratio), 2),
                'score'     => round($score, 2),
                'reason'    => $reason,
            ];
            if ($r['id'] > 0) {
                $anomaly_ids[$r['id']] = $reason;
            }
        }
    }

    usort($anomalies, static function (array $a, array $b): int {
        if ($b['score'] !== $a['score']) {
            return $b['score'] <=> $a['score'];
        }
        return $b['nominal'] <=> $a['nominal'];
    });

    return [
        'anomalies'   => $anomalies,
        'anomaly_ids' => $anomaly_ids,
        'stats'       => [
            'count'   => $n,
            'mean'    => round($mean, 2),
            'std_dev' => round($std_dev, 2),
        ],
    ];
}

/**
 * Ambil paket lengkap Smart Finance Insight (Proyeksi Saldo + Deteksi Anomali Pengeluaran).
 *
 * @param array<string, mixed> $monthly_series
 * @return array{
 *   forecast: array<string, mixed>,
 *   anomalies: array<int, array<string, mixed>>,
 *   anomaly_ids: array<int, string>,
 *   stats: array{count: int, mean: float, std_dev: float}
 * }
 */
function get_smart_finance_insights(PDO $pdo, array $monthly_series, float $saldo_akhir): array {
    $forecast = compute_weighted_cashflow_forecast($monthly_series, $saldo_akhir);

    try {
        $stmt = $pdo->query(
            "SELECT id, kategori, nominal, tanggal, deskripsi
             FROM transaksi_umum
             WHERE jenis = 'keluar'
             ORDER BY tanggal DESC, id DESC"
        );
        $expense_rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Smart Insight Read Error: " . $e->getMessage());
        $expense_rows = [];
    }

    $anomaly_result = detect_expense_anomalies($expense_rows);

    return [
        'forecast'    => $forecast,
        'anomalies'   => $anomaly_result['anomalies'],
        'anomaly_ids' => $anomaly_result['anomaly_ids'],
        'stats'       => $anomaly_result['stats'],
    ];
}
