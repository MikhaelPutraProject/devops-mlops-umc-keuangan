<?php
// src/includes/export.php
// Modul Export Laporan Excel/CSV (terfilter maupun penuh) dengan sanitasi anti formula injection

/**
 * Validasi dan normalisasi parameter filter export CSV/Excel.
 *
 * @param array<string, mixed> $input
 * @return array{scope: string, q: string, bulan: string, jenis: string, dari: string, sampai: string, sort: string}
 */
function normalize_export_filters(array $input): array {
    $scope = (($input['scope'] ?? 'filtered') === 'all') ? 'all' : 'filtered';
    if ($scope === 'all') {
        return [
            'scope'  => 'all',
            'q'      => '',
            'bulan'  => '',
            'jenis'  => '',
            'dari'   => '',
            'sampai' => '',
            'sort'   => 'terbaru',
        ];
    }

    $q = trim((string)($input['q'] ?? ''));
    $raw_bulan = trim((string)($input['bulan'] ?? ''));
    $bulan = in_array($raw_bulan, get_list_bulan(), true) ? $raw_bulan : '';

    $raw_jenis = trim((string)($input['jenis'] ?? ''));
    $jenis = in_array($raw_jenis, ['masuk', 'keluar'], true) ? $raw_jenis : '';

    $range = normalize_date_range(trim((string)($input['dari'] ?? '')), trim((string)($input['sampai'] ?? '')));

    $sort_options = get_sort_options();
    $raw_sort = trim((string)($input['sort'] ?? 'terbaru'));
    $sort = array_key_exists($raw_sort, $sort_options) ? $raw_sort : 'terbaru';

    return [
        'scope'  => 'filtered',
        'q'      => $q,
        'bulan'  => $bulan,
        'jenis'  => $jenis,
        'dari'   => $range['dari'],
        'sampai' => $range['sampai'],
        'sort'   => $sort,
    ];
}

/**
 * Cek apakah ada filter spesifik yang aktif pada export.
 *
 * @param array{scope: string, q: string, bulan: string, jenis: string, dari: string, sampai: string, sort: string} $filters
 */
function has_export_filters(array $filters): bool {
    return $filters['scope'] === 'filtered' && (
        $filters['q'] !== '' ||
        $filters['bulan'] !== '' ||
        $filters['jenis'] !== '' ||
        $filters['dari'] !== '' ||
        $filters['sampai'] !== '' ||
        $filters['sort'] !== 'terbaru'
    );
}

/**
 * Hitung ringkasan keuangan untuk dataset hasil export (kas, masuk, keluar, saldo bersih).
 *
 * @param array<int, array<string, mixed>> $daftar_kas
 * @param array<int, array<string, mixed>> $daftar_transaksi
 * @return array{jumlah_kas: int, total_kas: float, jumlah_masuk: int, total_masuk: float, jumlah_keluar: int, total_keluar: float, saldo_bersih: float}
 */
function compute_export_summary(array $daftar_kas, array $daftar_transaksi): array {
    $total_kas = 0.0;
    foreach ($daftar_kas as $k) {
        $total_kas += (float)($k['nominal'] ?? 0);
    }

    $jumlah_masuk = 0;
    $total_masuk = 0.0;
    $jumlah_keluar = 0;
    $total_keluar = 0.0;

    foreach ($daftar_transaksi as $t) {
        $nom = (float)($t['nominal'] ?? 0);
        if (($t['jenis'] ?? '') === 'masuk') {
            $jumlah_masuk++;
            $total_masuk += $nom;
        } elseif (($t['jenis'] ?? '') === 'keluar') {
            $jumlah_keluar++;
            $total_keluar += $nom;
        }
    }

    return [
        'jumlah_kas'    => count($daftar_kas),
        'total_kas'     => $total_kas,
        'jumlah_masuk'  => $jumlah_masuk,
        'total_masuk'   => $total_masuk,
        'jumlah_keluar' => $jumlah_keluar,
        'total_keluar'  => $total_keluar,
        'saldo_bersih'  => ($total_kas + $total_masuk) - $total_keluar,
    ];
}

/**
 * Format metadata filter aktif menjadi string ringkas untuk header laporan CSV.
 *
 * @param array{scope: string, q: string, bulan: string, jenis: string, dari: string, sampai: string, sort: string} $filters
 */
function format_export_filter_metadata(array $filters): string {
    if (!has_export_filters($filters)) {
        return 'Tanpa Filter (Seluruh Data)';
    }

    $parts = [];
    if ($filters['q'] !== '') {
        $parts[] = 'Kata Kunci: ' . $filters['q'];
    }
    if ($filters['bulan'] !== '') {
        $parts[] = 'Bulan Kas: ' . $filters['bulan'];
    }
    if ($filters['jenis'] !== '') {
        $parts[] = 'Arus Kas: ' . ($filters['jenis'] === 'masuk' ? 'Uang Masuk' : 'Uang Keluar');
    }
    if ($filters['dari'] !== '' || $filters['sampai'] !== '') {
        $dari = $filters['dari'] !== '' ? $filters['dari'] : 'Awal';
        $sampai = $filters['sampai'] !== '' ? $filters['sampai'] : 'Sekarang';
        $parts[] = "Periode: {$dari} s/d {$sampai}";
    }
    if ($filters['sort'] !== 'terbaru') {
        $sort_options = get_sort_options();
        $parts[] = 'Urutan: ' . ($sort_options[$filters['sort']] ?? $filters['sort']);
    }

    return implode(' | ', $parts);
}

/**
 * Bangun nomor dokumen resmi laporan keuangan UMC yang terstruktur.
 */
function build_report_document_number(?int $timestamp = null, string $scope = 'filtered'): string {
    $ts = $timestamp ?? time();
    $code = ($scope === 'all') ? 'ALL' : 'FLT';
    return sprintf('UMC/KEU/%s/%s/%s-%s', date('Y', $ts), date('m', $ts), $code, date('YmdHi', $ts));
}

/**
 * Format tanggal YYYY-MM-DD menjadi format resmi Bahasa Indonesia (misal: 30 Desember 2026).
 */
function format_tanggal_indonesia(string $ymd): string {
    if (!is_valid_date($ymd)) {
        return $ymd;
    }
    $parts = explode('-', $ymd);
    $bulan_list = get_list_bulan();
    $month_idx = (int)$parts[1] - 1;
    $month_name = $bulan_list[$month_idx] ?? $parts[1];
    return (int)$parts[2] . ' ' . $month_name . ' ' . $parts[0];
}

/**
 * Stream laporan keuangan dalam format CSV kompatibel Microsoft Excel (mengikuti filter aktif atau semua data).
 *
 * @param array<string, mixed> $raw_filters
 */
function export_laporan_csv(PDO $pdo, array $raw_filters = []): void {
    $filters = normalize_export_filters($raw_filters);
    $is_filtered = has_export_filters($filters);

    $daftar_kas = get_daftar_kas(
        $pdo,
        $filters['q'],
        $filters['bulan'],
        'all',
        $filters['dari'],
        $filters['sampai'],
        $filters['sort']
    );
    $daftar_transaksi = get_daftar_transaksi(
        $pdo,
        $filters['q'],
        $filters['jenis'],
        'all',
        $filters['dari'],
        $filters['sampai'],
        $filters['sort']
    );

    $summary = compute_export_summary($daftar_kas, $daftar_transaksi);
    $filter_meta = format_export_filter_metadata($filters);

    $audit_detail = $is_filtered
        ? "Mengunduh laporan keuangan terfilter CSV ({$filter_meta})"
        : 'Mengunduh laporan keuangan lengkap format Excel/CSV';

    log_audit(
        $pdo,
        isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        (string)($_SESSION['username'] ?? 'unknown'),
        (string)($_SESSION['role'] ?? 'unknown'),
        'EXPORT_CSV',
        'laporan',
        null,
        $audit_detail
    );

    $suffix = $is_filtered ? 'Terfilter_' : '';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Keuangan_UMC_' . $suffix . date('Y-m-d_His') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM agar rapi di Microsoft Excel

    fputcsv($output, ['LAPORAN KEUANGAN UMC (UNISBANK MEDIA CENTER)']);
    fputcsv($output, ['Tanggal Unduh:', date('d-m-Y H:i:s')]);
    fputcsv($output, ['Diunduh Oleh:', csv_safe(($_SESSION['nama_lengkap'] ?? 'Pengguna') . ' (' . ($_SESSION['role'] ?? '-') . ')')]);
    fputcsv($output, ['Cakupan Data:', $is_filtered ? 'Data Terfilter' : 'Seluruh Data']);
    fputcsv($output, ['Filter Aktif:', csv_safe($filter_meta)]);
    fputcsv($output, []);

    fputcsv($output, ['=== A. DATA PEMBAYARAN UANG KAS ANGGOTA ===']);
    fputcsv($output, ['No', 'Tanggal Bayar', 'NIM Anggota', 'Nama Anggota', 'Bulan Tagihan', 'Nominal (Rp)', 'Keterangan']);
    $no = 1;
    foreach ($daftar_kas as $r) {
        fputcsv($output, [
            $no++,
            csv_safe($r['tanggal_bayar']),
            csv_safe($r['nim_anggota']),
            csv_safe($r['nama_anggota']),
            csv_safe($r['bulan_tagihan']),
            $r['nominal'],
            csv_safe($r['keterangan']),
        ]);
    }
    fputcsv($output, ['', '', '', '', 'SUBTOTAL UANG KAS', $summary['total_kas'], $summary['jumlah_kas'] . ' transaksi']);

    fputcsv($output, []);
    fputcsv($output, ['=== B. DATA ARUS KAS (UANG MASUK & UANG KELUAR) ===']);
    fputcsv($output, ['No', 'Tanggal Transaksi', 'Jenis Arus', 'Kategori', 'Nominal (Rp)', 'Deskripsi Lengkap']);
    $no2 = 1;
    foreach ($daftar_transaksi as $r) {
        fputcsv($output, [
            $no2++,
            csv_safe($r['tanggal']),
            strtoupper(csv_safe($r['jenis'])),
            csv_safe($r['kategori']),
            $r['nominal'],
            csv_safe($r['deskripsi']),
        ]);
    }
    fputcsv($output, ['', '', '', 'SUBTOTAL MASUK', $summary['total_masuk'], $summary['jumlah_masuk'] . ' transaksi']);
    fputcsv($output, ['', '', '', 'SUBTOTAL KELUAR', $summary['total_keluar'], $summary['jumlah_keluar'] . ' transaksi']);

    fputcsv($output, []);
    fputcsv($output, ['=== C. RINGKASAN KEUANGAN PERIODE ===']);
    fputcsv($output, ['Komponen', 'Jumlah Data', 'Nominal (Rp)']);
    fputcsv($output, ['Total Uang Kas Anggota', $summary['jumlah_kas'], $summary['total_kas']]);
    fputcsv($output, ['Total Uang Masuk Lain', $summary['jumlah_masuk'], $summary['total_masuk']]);
    fputcsv($output, ['Total Uang Keluar', $summary['jumlah_keluar'], $summary['total_keluar']]);
    fputcsv($output, ['Saldo Bersih Periode', $summary['jumlah_kas'] + $summary['jumlah_masuk'] + $summary['jumlah_keluar'], $summary['saldo_bersih']]);

    fclose($output);
    exit;
}

/**
 * Stream daftar Master Anggota UKM UMC dalam format CSV kompatibel Microsoft Excel.
 */
function export_anggota_csv(PDO $pdo): void {
    $daftar_anggota = get_daftar_anggota($pdo);
    $jumlah_aktif = 0;
    $jumlah_nonaktif = 0;
    foreach ($daftar_anggota as $ag) {
        if ((int)($ag['status_aktif'] ?? 0) === 1) {
            $jumlah_aktif++;
        } else {
            $jumlah_nonaktif++;
        }
    }

    log_audit(
        $pdo,
        isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        (string)($_SESSION['username'] ?? 'unknown'),
        (string)($_SESSION['role'] ?? 'unknown'),
        'EXPORT_CSV',
        'anggota',
        null,
        'Mengunduh daftar Master Anggota UMC format Excel/CSV (' . count($daftar_anggota) . ' anggota)'
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Master_Anggota_UMC_' . date('Y-m-d_His') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['DAFTAR MASTER ANGGOTA UMC (UNISBANK MEDIA CENTER)']);
    fputcsv($output, ['Tanggal Unduh:', date('d-m-Y H:i:s')]);
    fputcsv($output, ['Total Anggota:', count($daftar_anggota), 'Aktif: ' . $jumlah_aktif, 'Nonaktif: ' . $jumlah_nonaktif]);
    fputcsv($output, []);

    fputcsv($output, ['No', 'NIM', 'Nama Lengkap', 'Divisi', 'Status', 'Tanggal Terdaftar']);
    $no = 1;
    foreach ($daftar_anggota as $ag) {
        fputcsv($output, [
            $no++,
            csv_safe($ag['nim']),
            csv_safe($ag['nama']),
            csv_safe($ag['divisi']),
            (int)($ag['status_aktif'] ?? 0) === 1 ? 'Aktif' : 'Nonaktif',
            csv_safe($ag['created_at'] ?? '-'),
        ]);
    }

    fclose($output);
    exit;
}
