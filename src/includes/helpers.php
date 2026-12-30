<?php
// src/includes/helpers.php
// Fungsi helper keuangan, query dashboard, export CSV/SQL, dan handler POST
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/anggota.php';

/**
 * Daftar bulan standar Indonesia untuk tagihan uang kas.
 *
 * @return string[]
 */
function get_list_bulan(): array {
    return [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
}

/**
 * Format angka menjadi string mata uang Rupiah (contoh: Rp 15.000).
 */
function format_rupiah(float $amount): string {
    $prefix = $amount < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($amount), 0, ',', '.');
}

/**
 * Ambil dan hapus flash message sukses/error dari session.
 *
 * @return array{sukses: string, error: string}
 */
function get_flash_messages(): array {
    $messages = [
        'sukses' => $_SESSION['flash_sukses'] ?? '',
        'error'  => $_SESSION['flash_error'] ?? '',
    ];
    unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);
    return $messages;
}

/**
 * Hitung ringkasan saldo utama UMC.
 *
 * @return array{total_kas: float, total_masuk: float, total_keluar: float, saldo_akhir: float}
 */
function get_ringkasan_saldo(PDO $pdo): array {
    $total_kas = (float) $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM uang_kas")->fetchColumn();
    $total_masuk = (float) $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM transaksi_umum WHERE jenis = 'masuk'")->fetchColumn();
    $total_keluar = (float) $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM transaksi_umum WHERE jenis = 'keluar'")->fetchColumn();
    $saldo_akhir = ($total_kas + $total_masuk) - $total_keluar;

    return [
        'total_kas'    => $total_kas,
        'total_masuk'  => $total_masuk,
        'total_keluar' => $total_keluar,
        'saldo_akhir'  => $saldo_akhir,
    ];
}

/**
 * Daftar opsi pengurutan tabel yang diizinkan (whitelist ketat anti SQL Injection).
 *
 * @return array<string, string>
 */
function get_sort_options(): array {
    return [
        'terbaru'      => 'Tanggal Terbaru',
        'terlama'      => 'Tanggal Terlama',
        'nominal_desc' => 'Nominal Terbesar',
        'nominal_asc'  => 'Nominal Terkecil',
    ];
}

/**
 * Resolusi klausa ORDER BY aman berdasarkan whitelist kolom tanggal dan opsi sort.
 */
function resolve_sort_clause(string $sort, string $date_column): string {
    $safe_col = in_array($date_column, ['tanggal_bayar', 'tanggal'], true) ? $date_column : 'id';

    switch ($sort) {
        case 'terlama':
            return "{$safe_col} ASC, id ASC";
        case 'nominal_desc':
            return "nominal DESC, {$safe_col} DESC, id DESC";
        case 'nominal_asc':
            return "nominal ASC, {$safe_col} ASC, id ASC";
        case 'terbaru':
        default:
            return "{$safe_col} DESC, id DESC";
    }
}

/**
 * Validasi dan normalisasi rentang tanggal (otomatis menukar bila tanggal awal > akhir).
 *
 * @return array{dari: string, sampai: string}
 */
function normalize_date_range(string $dari, string $sampai): array {
    $clean_dari = ($dari !== '' && is_valid_date($dari)) ? $dari : '';
    $clean_sampai = ($sampai !== '' && is_valid_date($sampai)) ? $sampai : '';

    if ($clean_dari !== '' && $clean_sampai !== '' && $clean_dari > $clean_sampai) {
        [$clean_dari, $clean_sampai] = [$clean_sampai, $clean_dari];
    }

    return [
        'dari'   => $clean_dari,
        'sampai' => $clean_sampai,
    ];
}

/**
 * Daftar opsi jumlah baris per halaman yang diizinkan.
 *
 * @return array<string, string>
 */
function get_limit_options(): array {
    return [
        '10'  => '10 / hal',
        '25'  => '25 / hal',
        '50'  => '50 / hal',
        'all' => 'Semua',
    ];
}

/**
 * Validasi parameter batas tampilan terhadap whitelist opsi.
 */
function normalize_limit_view(string $raw): string {
    $options = get_limit_options();
    return array_key_exists($raw, $options) ? $raw : '50';
}

/**
 * Hitung metadata pagination server-side secara aman (clamped ke rentang halaman valid).
 *
 * @return array{total_rows: int, per_page: int, total_pages: int, current_page: int, offset: int, from: int, to: int}
 */
function build_pagination(int $total_rows, int $requested_page, string $limit_view): array {
    $safe_total = max(0, $total_rows);
    $normalized_limit = normalize_limit_view($limit_view);

    if ($normalized_limit === 'all') {
        return [
            'total_rows'   => $safe_total,
            'per_page'     => 0,
            'total_pages'  => 1,
            'current_page' => 1,
            'offset'       => 0,
            'from'         => $safe_total > 0 ? 1 : 0,
            'to'           => $safe_total,
        ];
    }

    $per_page = (int)$normalized_limit;
    $total_pages = max(1, (int)ceil($safe_total / $per_page));
    $current_page = max(1, min($total_pages, $requested_page));
    $offset = ($current_page - 1) * $per_page;

    return [
        'total_rows'   => $safe_total,
        'per_page'     => $per_page,
        'total_pages'  => $total_pages,
        'current_page' => $current_page,
        'offset'       => $offset,
        'from'         => $safe_total > 0 ? ($offset + 1) : 0,
        'to'           => $safe_total > 0 ? min($safe_total, $offset + $per_page) : 0,
    ];
}

/**
 * Bangun URL query dashboard yang bersih dengan mempertahankan filter aktif, override tertentu, dan hapus key opsional.
 *
 * @param array<string, mixed> $base_params
 * @param array<string, mixed> $overrides
 * @param string[] $remove_keys
 */
function build_query_url(array $base_params, array $overrides = [], array $remove_keys = []): string {
    $merged = array_merge($base_params, $overrides);
    foreach ($remove_keys as $k) {
        unset($merged[$k]);
    }

    $clean = [];
    foreach ($merged as $k => $v) {
        $str = trim((string)$v);
        if ($str === '') {
            continue;
        }
        if ($k === 'sort' && $str === 'terbaru') {
            continue;
        }
        if ($k === 'limit' && $str === '50') {
            continue;
        }
        if (($k === 'page_kas' || $k === 'page_trx') && (int)$str <= 1) {
            continue;
        }
        $clean[$k] = $str;
    }

    return 'index.php' . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

/**
 * Bangun daftar Active Filter Chips (label, nilai, dan tautan hapus satu per satu).
 *
 * @param array<string, string> $filters
 * @param array<string, string> $sort_options
 * @return array<int, array{key: string, label: string, value: string, remove_url: string}>
 */
function build_active_filter_chips(array $filters, array $sort_options): array {
    $chips = [];
    $limit_options = get_limit_options();

    if (($filters['q'] ?? '') !== '') {
        $chips[] = [
            'key'        => 'q',
            'label'      => 'Cari',
            'value'      => $filters['q'],
            'remove_url' => build_query_url($filters, [], ['q', 'page_kas', 'page_trx']),
        ];
    }
    if (($filters['bulan'] ?? '') !== '') {
        $chips[] = [
            'key'        => 'bulan',
            'label'      => 'Bulan Kas',
            'value'      => $filters['bulan'],
            'remove_url' => build_query_url($filters, [], ['bulan', 'page_kas']),
        ];
    }
    if (($filters['jenis'] ?? '') !== '') {
        $jenis_label = $filters['jenis'] === 'masuk' ? 'Uang Masuk' : 'Uang Keluar';
        $chips[] = [
            'key'        => 'jenis',
            'label'      => 'Arus Kas',
            'value'      => $jenis_label,
            'remove_url' => build_query_url($filters, [], ['jenis', 'page_trx']),
        ];
    }
    if (($filters['dari'] ?? '') !== '') {
        $chips[] = [
            'key'        => 'dari',
            'label'      => 'Dari',
            'value'      => $filters['dari'],
            'remove_url' => build_query_url($filters, [], ['dari', 'page_kas', 'page_trx']),
        ];
    }
    if (($filters['sampai'] ?? '') !== '') {
        $chips[] = [
            'key'        => 'sampai',
            'label'      => 'Sampai',
            'value'      => $filters['sampai'],
            'remove_url' => build_query_url($filters, [], ['sampai', 'page_kas', 'page_trx']),
        ];
    }
    if (($filters['sort'] ?? 'terbaru') !== 'terbaru') {
        $chips[] = [
            'key'        => 'sort',
            'label'      => 'Urutan',
            'value'      => $sort_options[$filters['sort']] ?? $filters['sort'],
            'remove_url' => build_query_url($filters, [], ['sort', 'page_kas', 'page_trx']),
        ];
    }
    if (($filters['limit'] ?? '50') !== '50') {
        $chips[] = [
            'key'        => 'limit',
            'label'      => 'Tampil',
            'value'      => $limit_options[$filters['limit']] ?? $filters['limit'],
            'remove_url' => build_query_url($filters, [], ['limit', 'page_kas', 'page_trx']),
        ];
    }

    return $chips;
}

/**
 * Query daftar pembayaran uang kas anggota beserta metadata pagination server-side.
 *
 * @return array{rows: array<int, array<string, mixed>>, pagination: array{total_rows: int, per_page: int, total_pages: int, current_page: int, offset: int, from: int, to: int}}
 */
function get_daftar_kas_paginated(
    PDO $pdo,
    string $keyword,
    string $filter_bulan,
    string $limit_view,
    int $page = 1,
    string $tanggal_dari = '',
    string $tanggal_sampai = '',
    string $sort = 'terbaru'
): array {
    $where = " WHERE (nama_anggota LIKE :q1 OR nim_anggota LIKE :q2 OR keterangan LIKE :q3)";
    $paramsKas = [
        'q1' => "%{$keyword}%",
        'q2' => "%{$keyword}%",
        'q3' => "%{$keyword}%",
    ];
    if ($filter_bulan !== '') {
        $where .= " AND bulan_tagihan = :bulan";
        $paramsKas['bulan'] = $filter_bulan;
    }
    if ($tanggal_dari !== '') {
        $where .= " AND tanggal_bayar >= :tgl_dari";
        $paramsKas['tgl_dari'] = $tanggal_dari;
    }
    if ($tanggal_sampai !== '') {
        $where .= " AND tanggal_bayar <= :tgl_sampai";
        $paramsKas['tgl_sampai'] = $tanggal_sampai;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM uang_kas" . $where);
    $countStmt->execute($paramsKas);
    $total_rows = (int)$countStmt->fetchColumn();

    $pagination = build_pagination($total_rows, $page, $limit_view);

    $sqlKas = "SELECT * FROM uang_kas" . $where . " ORDER BY " . resolve_sort_clause($sort, 'tanggal_bayar');
    if ($pagination['per_page'] > 0) {
        $sqlKas .= " LIMIT :lim OFFSET :off";
    }

    $stmtKas = $pdo->prepare($sqlKas);
    foreach ($paramsKas as $key => $val) {
        $stmtKas->bindValue(':' . $key, $val);
    }
    if ($pagination['per_page'] > 0) {
        $stmtKas->bindValue(':lim', $pagination['per_page'], PDO::PARAM_INT);
        $stmtKas->bindValue(':off', $pagination['offset'], PDO::PARAM_INT);
    }
    $stmtKas->execute();

    return [
        'rows'       => $stmtKas->fetchAll(),
        'pagination' => $pagination,
    ];
}

/**
 * Query daftar pembayaran uang kas anggota (wrapper kompatibel).
 */
function get_daftar_kas(
    PDO $pdo,
    string $keyword,
    string $filter_bulan,
    string $limit_view,
    string $tanggal_dari = '',
    string $tanggal_sampai = '',
    string $sort = 'terbaru'
): array {
    return get_daftar_kas_paginated($pdo, $keyword, $filter_bulan, $limit_view, 1, $tanggal_dari, $tanggal_sampai, $sort)['rows'];
}

/**
 * Query daftar transaksi arus kas umum beserta metadata pagination server-side.
 *
 * @return array{rows: array<int, array<string, mixed>>, pagination: array{total_rows: int, per_page: int, total_pages: int, current_page: int, offset: int, from: int, to: int}}
 */
function get_daftar_transaksi_paginated(
    PDO $pdo,
    string $keyword,
    string $filter_jenis,
    string $limit_view,
    int $page = 1,
    string $tanggal_dari = '',
    string $tanggal_sampai = '',
    string $sort = 'terbaru'
): array {
    $where = " WHERE (kategori LIKE :t1 OR deskripsi LIKE :t2)";
    $paramsTrx = [
        't1' => "%{$keyword}%",
        't2' => "%{$keyword}%",
    ];
    if (in_array($filter_jenis, ['masuk', 'keluar'], true)) {
        $where .= " AND jenis = :jenis";
        $paramsTrx['jenis'] = $filter_jenis;
    }
    if ($tanggal_dari !== '') {
        $where .= " AND tanggal >= :tgl_dari";
        $paramsTrx['tgl_dari'] = $tanggal_dari;
    }
    if ($tanggal_sampai !== '') {
        $where .= " AND tanggal <= :tgl_sampai";
        $paramsTrx['tgl_sampai'] = $tanggal_sampai;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi_umum" . $where);
    $countStmt->execute($paramsTrx);
    $total_rows = (int)$countStmt->fetchColumn();

    $pagination = build_pagination($total_rows, $page, $limit_view);

    $sqlTrx = "SELECT * FROM transaksi_umum" . $where . " ORDER BY " . resolve_sort_clause($sort, 'tanggal');
    if ($pagination['per_page'] > 0) {
        $sqlTrx .= " LIMIT :lim OFFSET :off";
    }

    $stmtTrx = $pdo->prepare($sqlTrx);
    foreach ($paramsTrx as $key => $val) {
        $stmtTrx->bindValue(':' . $key, $val);
    }
    if ($pagination['per_page'] > 0) {
        $stmtTrx->bindValue(':lim', $pagination['per_page'], PDO::PARAM_INT);
        $stmtTrx->bindValue(':off', $pagination['offset'], PDO::PARAM_INT);
    }
    $stmtTrx->execute();

    return [
        'rows'       => $stmtTrx->fetchAll(),
        'pagination' => $pagination,
    ];
}

/**
 * Query daftar transaksi arus kas umum (wrapper kompatibel).
 */
function get_daftar_transaksi(
    PDO $pdo,
    string $keyword,
    string $filter_jenis,
    string $limit_view,
    string $tanggal_dari = '',
    string $tanggal_sampai = '',
    string $sort = 'terbaru'
): array {
    return get_daftar_transaksi_paginated($pdo, $keyword, $filter_jenis, $limit_view, 1, $tanggal_dari, $tanggal_sampai, $sort)['rows'];
}

/**
 * Cek apakah pembayaran uang kas untuk NIM dan bulan tagihan tertentu sudah tercatat.
 */
function is_duplicate_kas(PDO $pdo, string $nim, string $bulan, ?int $exclude_id = null): bool {
    if ($exclude_id !== null && $exclude_id > 0) {
        $stmt = $pdo->prepare("SELECT id FROM uang_kas WHERE nim_anggota = :nim AND bulan_tagihan = :bulan AND id <> :id LIMIT 1");
        $stmt->execute(['nim' => $nim, 'bulan' => $bulan, 'id' => $exclude_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM uang_kas WHERE nim_anggota = :nim AND bulan_tagihan = :bulan LIMIT 1");
        $stmt->execute(['nim' => $nim, 'bulan' => $bulan]);
    }
    return $stmt->fetch() !== false;
}

/**
 * Bentuk peta rekap kas 12 bulan terurut dari hasil agregasi database (mudah diuji secara unit).
 *
 * @param array<int, array<string, mixed>> $rows
 * @param string[] $list_bulan
 * @return array{per_bulan: array<int, array{bulan: string, jumlah_anggota: int, jumlah_transaksi: int, total_nominal: float}>, bulan_aktif: int, total_bayar_bulanan: int}
 */
function build_rekap_kas_map(array $rows, array $list_bulan): array {
    $indexed = [];
    foreach ($rows as $row) {
        $bulan = (string)($row['bulan_tagihan'] ?? '');
        if ($bulan === '') {
            continue;
        }
        $indexed[$bulan] = [
            'jumlah_anggota'   => (int)($row['jumlah_anggota'] ?? 0),
            'jumlah_transaksi' => (int)($row['jumlah_transaksi'] ?? 0),
            'total_nominal'    => (float)($row['total_nominal'] ?? 0),
        ];
    }

    $per_bulan = [];
    $bulan_aktif = 0;
    $total_bayar_bulanan = 0;

    foreach ($list_bulan as $bulan) {
        $entry = $indexed[$bulan] ?? [
            'jumlah_anggota'   => 0,
            'jumlah_transaksi' => 0,
            'total_nominal'    => 0.0,
        ];
        if ($entry['jumlah_anggota'] > 0) {
            $bulan_aktif++;
            $total_bayar_bulanan += $entry['jumlah_anggota'];
        }
        $per_bulan[] = [
            'bulan'            => $bulan,
            'jumlah_anggota'   => $entry['jumlah_anggota'],
            'jumlah_transaksi' => $entry['jumlah_transaksi'],
            'total_nominal'    => $entry['total_nominal'],
        ];
    }

    return [
        'per_bulan'           => $per_bulan,
        'bulan_aktif'         => $bulan_aktif,
        'total_bayar_bulanan' => $total_bayar_bulanan,
    ];
}

/**
 * Ambil rekap pembayaran uang kas per bulan beserta total anggota unik tercatat.
 *
 * @param string[] $list_bulan
 * @return array{per_bulan: array<int, array{bulan: string, jumlah_anggota: int, jumlah_transaksi: int, total_nominal: float}>, bulan_aktif: int, total_bayar_bulanan: int, total_anggota_unik: int}
 */
function get_rekap_kas_bulanan(PDO $pdo, array $list_bulan): array {
    $rows = $pdo->query(
        "SELECT bulan_tagihan, COUNT(DISTINCT nim_anggota) AS jumlah_anggota, COUNT(*) AS jumlah_transaksi, COALESCE(SUM(nominal), 0) AS total_nominal
         FROM uang_kas
         GROUP BY bulan_tagihan"
    )->fetchAll();

    $total_anggota_unik = (int) $pdo->query("SELECT COUNT(DISTINCT nim_anggota) FROM uang_kas")->fetchColumn();
    $rekap = build_rekap_kas_map($rows, $list_bulan);
    $rekap['total_anggota_unik'] = $total_anggota_unik;
    $rekap['total_anggota_aktif'] = count_anggota_aktif($pdo);

    return $rekap;
}

/**
 * Stream laporan keuangan dalam format CSV kompatibel Microsoft Excel (dengan sanitasi formula injection).
 */
function export_laporan_csv(PDO $pdo): void {
    log_audit(
        $pdo,
        isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        (string)($_SESSION['username'] ?? 'unknown'),
        (string)($_SESSION['role'] ?? 'unknown'),
        'EXPORT_CSV',
        'laporan',
        null,
        'Mengunduh laporan keuangan format Excel/CSV'
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Keuangan_UMC_' . date('Y-m-d_His') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM agar rapi di Microsoft Excel

    fputcsv($output, ['LAPORAN KEUANGAN UMC (UNISBANK MEDIA CENTER)']);
    fputcsv($output, ['Tanggal Unduh:', date('d-m-Y H:i:s')]);
    fputcsv($output, []);

    fputcsv($output, ['=== A. DATA PEMBAYARAN UANG KAS ANGGOTA ===']);
    fputcsv($output, ['No', 'Tanggal Bayar', 'NIM Anggota', 'Nama Anggota', 'Bulan Tagihan', 'Nominal (Rp)', 'Keterangan']);
    $stmtKasExp = $pdo->query("SELECT * FROM uang_kas ORDER BY tanggal_bayar DESC, id DESC");
    $no = 1;
    while ($r = $stmtKasExp->fetch()) {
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
    $stmtTrxExp = $pdo->query("SELECT * FROM transaksi_umum ORDER BY tanggal DESC, id DESC");
    $no2 = 1;
    while ($r = $stmtTrxExp->fetch()) {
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

/**
 * Stream backup SQL untuk data keuangan (tabel users tidak diekspor demi keamanan hash password).
 */
function export_backup_sql(PDO $pdo): void {
    log_audit(
        $pdo,
        isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        (string)($_SESSION['username'] ?? 'unknown'),
        (string)($_SESSION['role'] ?? 'unknown'),
        'BACKUP_SQL',
        'database',
        null,
        'Mengunduh backup SQL tabel uang_kas & transaksi_umum'
    );

    $tables = ['uang_kas', 'transaksi_umum'];
    $sqlScript = "-- BACKUP DATA KEUANGAN SISTEM UMC\n-- Digenerate pada: " . date('Y-m-d H:i:s') . "\n\n";
    $sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $query = $pdo->query("SELECT * FROM `{$table}`");
        $numFields = $query->columnCount();
        $sqlScript .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        $sqlScript .= $createRow[1] . ";\n\n";

        while ($row = $query->fetch(PDO::FETCH_NUM)) {
            $sqlScript .= "INSERT INTO `{$table}` VALUES(";
            $values = [];
            for ($j = 0; $j < $numFields; $j++) {
                $values[] = ($row[$j] === null) ? "NULL" : $pdo->quote((string)$row[$j]);
            }
            $sqlScript .= implode(',', $values) . ");\n";
        }
        $sqlScript .= "\n";
    }

    $sqlScript .= "SET FOREIGN_KEY_CHECKS=1;\n";

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename=Backup_DB_UMC_' . date('Y-m-d_His') . '.sql');
    echo $sqlScript;
    exit;
}

/**
 * Tangani perubahan password mandiri untuk pengguna yang sedang login (Bendahara maupun Ketua).
 */
function handle_ganti_password(PDO $pdo, int $user_id): void {
    $password_lama = (string)($_POST['password_lama'] ?? '');
    $password_baru = (string)($_POST['password_baru'] ?? '');
    $konfirmasi = (string)($_POST['konfirmasi_password'] ?? '');

    if ($password_lama === '' || $password_baru === '' || $konfirmasi === '') {
        $_SESSION['flash_error'] = 'Semua kolom password wajib diisi.';
        return;
    }

    if ($password_baru !== $konfirmasi) {
        $_SESSION['flash_error'] = 'Konfirmasi password baru tidak cocok.';
        return;
    }

    $strength_error = validate_password_strength($password_baru);
    if ($strength_error !== null) {
        $_SESSION['flash_error'] = $strength_error;
        return;
    }

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password_lama, $user['password_hash'])) {
        $_SESSION['flash_error'] = 'Password saat ini yang Anda masukkan salah.';
        return;
    }

    if (password_verify($password_baru, $user['password_hash'])) {
        $_SESSION['flash_error'] = 'Password baru tidak boleh sama dengan password saat ini.';
        return;
    }

    $new_hash = password_hash($password_baru, PASSWORD_BCRYPT);
    $upd = $pdo->prepare("UPDATE users SET password_hash = :hash, failed_attempts = 0, locked_until = NULL WHERE id = :id");
    $upd->execute([
        'hash' => $new_hash,
        'id'   => $user_id,
    ]);

    // Rotasi session ID & CSRF token setelah pergantian kredensial
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    unset($_SESSION['csrf_token']);

    log_audit(
        $pdo,
        $user_id,
        (string)($_SESSION['username'] ?? 'unknown'),
        (string)($_SESSION['role'] ?? 'unknown'),
        'GANTI_PASSWORD',
        'users',
        $user_id,
        'Memperbarui password akun secara mandiri'
    );

    $_SESSION['flash_sukses'] = 'Password akun Anda berhasil diperbarui! Gunakan password baru saat login berikutnya.';
}

/**
 * Tangani seluruh aksi POST dashboard (ganti password untuk semua role; backup & CRUD khusus Bendahara).
 */
function handle_dashboard_post(PDO $pdo, int $user_id, array $list_bulan): void {
    require_role(['bendahara', 'ketua']);

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_error'] = 'Token keamanan CSRF tidak valid. Silakan muat ulang halaman.';
        header("Location: index.php");
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ganti_password') {
        handle_ganti_password($pdo, $user_id);
        header("Location: index.php");
        exit;
    }

    // Seluruh aksi selain ganti password hanya diizinkan untuk role Bendahara
    require_role(['bendahara']);

    $actor_username = (string)($_SESSION['username'] ?? 'bendahara');
    $actor_role = (string)($_SESSION['role'] ?? 'bendahara');

    if ($aksi === 'backup_sql') {
        export_backup_sql($pdo);
    }

    if (handle_anggota_post($pdo, $user_id, $actor_username, $actor_role, $aksi)) {
        header("Location: index.php");
        exit;
    }

    if ($aksi === 'tambah_kas') {
        $nim = trim($_POST['nim_anggota'] ?? '');
        $nama = trim($_POST['nama_anggota'] ?? '');
        $bulan = trim($_POST['bulan_tagihan'] ?? '');
        $nominal = filter_var($_POST['nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $tanggal = trim($_POST['tanggal_bayar'] ?? '');
        $ket = trim($_POST['keterangan'] ?? '-');

        if (!preg_match('/^[0-9.]{8,25}$/', $nim)) {
            $_SESSION['flash_error'] = 'Format NIM tidak valid (gunakan angka dan titik).';
        } elseif ($nama === '' || $nominal === false || $nominal <= 0) {
            $_SESSION['flash_error'] = 'Nama anggota dan nominal kas wajib diisi dengan benar.';
        } elseif (!in_array($bulan, $list_bulan, true) || !is_valid_date($tanggal)) {
            $_SESSION['flash_error'] = 'Bulan tagihan atau tanggal bayar tidak valid.';
        } elseif (is_duplicate_kas($pdo, $nim, $bulan)) {
            $_SESSION['flash_error'] = "Pembayaran uang kas untuk NIM {$nim} pada bulan {$bulan} sudah tercatat (tidak boleh duplikat).";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO uang_kas (nim_anggota, nama_anggota, bulan_tagihan, nominal, tanggal_bayar, keterangan, created_by) VALUES (:nim, :nama, :bulan, :nominal, :tgl, :ket, :uid)");
                $stmt->execute([
                    'nim' => $nim, 'nama' => $nama, 'bulan' => $bulan,
                    'nominal' => $nominal, 'tgl' => $tanggal, 'ket' => ($ket !== '' ? $ket : 'Lunas'), 'uid' => $user_id,
                ]);
                $new_id = (int)$pdo->lastInsertId();
                log_audit(
                    $pdo,
                    $user_id,
                    $actor_username,
                    $actor_role,
                    'TAMBAH_KAS',
                    'uang_kas',
                    $new_id > 0 ? $new_id : null,
                    "Tambah kas {$nama} ({$nim}) bulan {$bulan} sebesar " . format_rupiah((float)$nominal)
                );
                $_SESSION['flash_sukses'] = 'Data pembayaran uang kas anggota berhasil ditambahkan!';
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "Pembayaran uang kas untuk NIM {$nim} pada bulan {$bulan} sudah tercatat (tidak boleh duplikat).";
                } else {
                    error_log('Insert Kas Error: ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Gagal menyimpan data uang kas. Silakan coba lagi.';
                }
            }
        }
    } elseif ($aksi === 'edit_kas') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $nim = trim($_POST['nim_anggota'] ?? '');
        $nama = trim($_POST['nama_anggota'] ?? '');
        $bulan = trim($_POST['bulan_tagihan'] ?? '');
        $nominal = filter_var($_POST['nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $tanggal = trim($_POST['tanggal_bayar'] ?? '');
        $ket = trim($_POST['keterangan'] ?? '-');

        if (!$id || !preg_match('/^[0-9.]{8,25}$/', $nim) || $nama === '' || $nominal === false || $nominal <= 0 || !in_array($bulan, $list_bulan, true) || !is_valid_date($tanggal)) {
            $_SESSION['flash_error'] = 'Data perubahan uang kas tidak valid.';
        } elseif (is_duplicate_kas($pdo, $nim, $bulan, (int)$id)) {
            $_SESSION['flash_error'] = "Pembayaran uang kas untuk NIM {$nim} pada bulan {$bulan} sudah tercatat pada data lain (tidak boleh duplikat).";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE uang_kas SET nim_anggota = :nim, nama_anggota = :nama, bulan_tagihan = :bulan, nominal = :nominal, tanggal_bayar = :tgl, keterangan = :ket WHERE id = :id");
                $stmt->execute([
                    'nim' => $nim, 'nama' => $nama, 'bulan' => $bulan,
                    'nominal' => $nominal, 'tgl' => $tanggal, 'ket' => ($ket !== '' ? $ket : '-'), 'id' => $id,
                ]);
                log_audit(
                    $pdo,
                    $user_id,
                    $actor_username,
                    $actor_role,
                    'EDIT_KAS',
                    'uang_kas',
                    (int)$id,
                    "Ubah kas #{$id}: {$nama} ({$bulan}) menjadi " . format_rupiah((float)$nominal)
                );
                $_SESSION['flash_sukses'] = 'Data uang kas anggota berhasil diperbarui!';
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $_SESSION['flash_error'] = "Pembayaran uang kas untuk NIM {$nim} pada bulan {$bulan} sudah tercatat pada data lain (tidak boleh duplikat).";
                } else {
                    error_log('Update Kas Error: ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Gagal memperbarui data uang kas. Silakan coba lagi.';
                }
            }
        }
    } elseif ($aksi === 'tambah_transaksi') {
        $jenis = $_POST['jenis'] ?? '';
        $kategori = trim($_POST['kategori'] ?? '');
        $nominal = filter_var($_POST['nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $tanggal = trim($_POST['tanggal'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!in_array($jenis, ['masuk', 'keluar'], true) || $kategori === '' || $deskripsi === '' || $nominal === false || $nominal <= 0 || !is_valid_date($tanggal)) {
            $_SESSION['flash_error'] = 'Data transaksi arus kas tidak lengkap atau tidak valid.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO transaksi_umum (jenis, kategori, nominal, tanggal, deskripsi, created_by) VALUES (:jenis, :kat, :nominal, :tgl, :desk, :uid)");
            $stmt->execute([
                'jenis' => $jenis, 'kat' => $kategori, 'nominal' => $nominal,
                'tgl' => $tanggal, 'desk' => $deskripsi, 'uid' => $user_id,
            ]);
            $new_id = (int)$pdo->lastInsertId();
            $jenis_label = strtoupper($jenis);
            log_audit(
                $pdo,
                $user_id,
                $actor_username,
                $actor_role,
                'TAMBAH_TRANSAKSI',
                'transaksi_umum',
                $new_id > 0 ? $new_id : null,
                "Tambah arus {$jenis_label} ({$kategori}) sebesar " . format_rupiah((float)$nominal)
            );
            $_SESSION['flash_sukses'] = 'Transaksi arus kas UMC berhasil disimpan!';
        }
    } elseif ($aksi === 'edit_transaksi') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $jenis = $_POST['jenis'] ?? '';
        $kategori = trim($_POST['kategori'] ?? '');
        $nominal = filter_var($_POST['nominal'] ?? 0, FILTER_VALIDATE_FLOAT);
        $tanggal = trim($_POST['tanggal'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!$id || !in_array($jenis, ['masuk', 'keluar'], true) || $kategori === '' || $deskripsi === '' || $nominal === false || $nominal <= 0 || !is_valid_date($tanggal)) {
            $_SESSION['flash_error'] = 'Data perubahan transaksi tidak valid.';
        } else {
            $stmt = $pdo->prepare("UPDATE transaksi_umum SET jenis = :jenis, kategori = :kat, nominal = :nominal, tanggal = :tgl, deskripsi = :desk WHERE id = :id");
            $stmt->execute([
                'jenis' => $jenis, 'kat' => $kategori, 'nominal' => $nominal,
                'tgl' => $tanggal, 'desk' => $deskripsi, 'id' => $id,
            ]);
            $jenis_label = strtoupper($jenis);
            log_audit(
                $pdo,
                $user_id,
                $actor_username,
                $actor_role,
                'EDIT_TRANSAKSI',
                'transaksi_umum',
                (int)$id,
                "Ubah arus #{$id}: {$jenis_label} ({$kategori}) menjadi " . format_rupiah((float)$nominal)
            );
            $_SESSION['flash_sukses'] = 'Data transaksi arus kas berhasil diperbarui!';
        }
    } elseif ($aksi === 'hapus_data') {
        $tipe = $_POST['tipe'] ?? '';
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id && $tipe === 'kas') {
            $sel = $pdo->prepare("SELECT nama_anggota, nim_anggota, bulan_tagihan, nominal FROM uang_kas WHERE id = :id LIMIT 1");
            $sel->execute(['id' => $id]);
            $old = $sel->fetch();

            $stmt = $pdo->prepare("DELETE FROM uang_kas WHERE id = :id");
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) {
                $desc = $old
                    ? "Hapus kas #{$id}: {$old['nama_anggota']} ({$old['bulan_tagihan']}) " . format_rupiah((float)$old['nominal'])
                    : "Hapus kas #{$id}";
                log_audit($pdo, $user_id, $actor_username, $actor_role, 'HAPUS_KAS', 'uang_kas', (int)$id, $desc);
            }
            $_SESSION['flash_sukses'] = 'Data uang kas anggota berhasil dihapus secara permanen.';
        } elseif ($id && $tipe === 'transaksi') {
            $sel = $pdo->prepare("SELECT jenis, kategori, nominal FROM transaksi_umum WHERE id = :id LIMIT 1");
            $sel->execute(['id' => $id]);
            $old = $sel->fetch();

            $stmt = $pdo->prepare("DELETE FROM transaksi_umum WHERE id = :id");
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) {
                $desc = $old
                    ? "Hapus arus #{$id}: " . strtoupper($old['jenis']) . " ({$old['kategori']}) " . format_rupiah((float)$old['nominal'])
                    : "Hapus arus #{$id}";
                log_audit($pdo, $user_id, $actor_username, $actor_role, 'HAPUS_TRANSAKSI', 'transaksi_umum', (int)$id, $desc);
            }
            $_SESSION['flash_sukses'] = 'Data transaksi umum berhasil dihapus secara permanen.';
        }
    }

    header("Location: index.php");
    exit;
}
