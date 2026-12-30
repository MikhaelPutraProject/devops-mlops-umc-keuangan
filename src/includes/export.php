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

    $audit_detail = $is_filtered
        ? 'Mengunduh laporan keuangan terfilter format Excel/CSV'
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
    fputcsv($output, ['Cakupan Data:', $is_filtered ? 'Data Terfilter' : 'Seluruh Data']);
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
    fclose($output);
    exit;
}
