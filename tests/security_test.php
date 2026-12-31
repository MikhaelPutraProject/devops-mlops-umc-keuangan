<?php
// tests/security_test.php
// Unit test & pemeriksaan statis keamanan tanpa dependensi eksternal

declare(strict_types=1);

require_once __DIR__ . '/../src/config/security.php';
require_once __DIR__ . '/../src/includes/helpers.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
}

// 1. XSS output escaping
assert_true(
    e('<script>alert("xss")</script>') === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
    'e() escapes HTML tags and double quotes'
);
assert_true(
    e("O'Reilly & Co") === "O&#039;Reilly &amp; Co",
    'e() escapes single quotes and ampersands'
);

// 2. CSV Formula Injection sanitization
assert_true(csv_safe('=SUM(A1:A5)') === "'=SUM(A1:A5)", 'csv_safe() neutralizes leading =');
assert_true(csv_safe('+cmd|calc') === "'+cmd|calc", 'csv_safe() neutralizes leading +');
assert_true(csv_safe('-1+1') === "'-1+1", 'csv_safe() neutralizes leading -');
assert_true(csv_safe('@SUM(1,1)') === "'@SUM(1,1)", 'csv_safe() neutralizes leading @');
assert_true(csv_safe('Lunas via QRIS') === 'Lunas via QRIS', 'csv_safe() preserves safe strings');

// 3. Date validation
assert_true(is_valid_date('2026-10-19'), 'is_valid_date() accepts valid YYYY-MM-DD');
assert_true(!is_valid_date('2026-02-29'), 'is_valid_date() rejects invalid leap date');
assert_true(!is_valid_date('19-10-2026'), 'is_valid_date() rejects wrong format');
assert_true(!is_valid_date("2026-10-19' OR 1=1--"), 'is_valid_date() rejects injection payload');

// 4. CSRF token generation & validation
$_SESSION = [];
$token = generate_csrf_token();
assert_true(strlen($token) === 64 && ctype_xdigit($token), 'generate_csrf_token() produces 64-char hex token');
assert_true(verify_csrf_token($token), 'verify_csrf_token() accepts valid token');
assert_true(!verify_csrf_token('invalid-token'), 'verify_csrf_token() rejects invalid token');
assert_true(!verify_csrf_token(null), 'verify_csrf_token() rejects null token');

// 5. Env loader helper
putenv('UMC_TEST_VAR=from_os_env');
assert_true(env('UMC_TEST_VAR', 'fallback') === 'from_os_env', 'env() reads OS environment variable');
assert_true(env('UMC_NONEXISTENT_VAR_XYZ', 'fallback') === 'fallback', 'env() returns default when unset');

// 6. Static security checks on codebase
$dbConfig = file_get_contents(__DIR__ . '/../src/config/database.php');
assert_true($dbConfig !== false && !str_contains($dbConfig, '@ycylserver') && !str_contains($dbConfig, '@ServerYcYlKeY'), 'database.php has no hardcoded production credentials');
assert_true($dbConfig !== false && str_contains($dbConfig, 'ATTR_EMULATE_PREPARES') && str_contains($dbConfig, 'false'), 'database.php disables emulated prepares');

$sqlFile = file_get_contents(__DIR__ . '/../docs/database.sql');
preg_match("/'bendahara',\s*'[^']+',\s*'([^']+)'/", (string)$sqlFile, $matches);
assert_true(!empty($matches[1]) && password_verify('PasswordUMC#2026', $matches[1]), 'docs/database.sql bcrypt hash matches PasswordUMC#2026');

// 7. Modular dashboard helpers
assert_true(format_rupiah(15000.0) === 'Rp 15.000', 'format_rupiah() formats positive amount');
assert_true(format_rupiah(-250000.0) === '-Rp 250.000', 'format_rupiah() formats negative amount');
assert_true(count(get_list_bulan()) === 12 && get_list_bulan()[0] === 'Januari' && get_list_bulan()[11] === 'Desember', 'get_list_bulan() returns 12 Indonesian months');

$_SESSION = ['flash_sukses' => 'Berhasil', 'flash_error' => ''];
$flash = get_flash_messages();
assert_true($flash['sukses'] === 'Berhasil' && !isset($_SESSION['flash_sukses']), 'get_flash_messages() reads and clears session flash');

// 8. Password strength validator
assert_true(validate_password_strength('Ab1!') !== null, 'validate_password_strength() rejects password shorter than 8 chars');
assert_true(validate_password_strength(str_repeat('Aa1!', 20)) !== null, 'validate_password_strength() rejects password longer than 72 chars');
assert_true(validate_password_strength('password1!') !== null, 'validate_password_strength() requires uppercase letter');
assert_true(validate_password_strength('PASSWORD1!') !== null, 'validate_password_strength() requires lowercase letter');
assert_true(validate_password_strength('Password!') !== null, 'validate_password_strength() requires digit');
assert_true(validate_password_strength('Password123') !== null, 'validate_password_strength() requires symbol');
assert_true(validate_password_strength('KetuaBaru#2027') === null, 'validate_password_strength() accepts strong password');

// 9. Audit log helpers & schema
$badgeTambah = format_audit_badge('TAMBAH_KAS');
assert_true($badgeTambah['label'] === 'Tambah Kas' && $badgeTambah['group'] === 'kas', 'format_audit_badge() maps TAMBAH_KAS correctly');
$badgeUnknown = format_audit_badge('CUSTOM_EVENT');
assert_true($badgeUnknown['label'] === 'CUSTOM_EVENT' && $badgeUnknown['group'] === 'other', 'format_audit_badge() handles unknown action gracefully');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
assert_true(get_client_ip() === '127.0.0.1', 'get_client_ip() validates REMOTE_ADDR IPv4');
$migSql = file_get_contents(__DIR__ . '/../docs/migrations/001_add_audit_logs.sql');
assert_true($migSql !== false && str_contains($migSql, 'CREATE TABLE IF NOT EXISTS audit_logs'), 'Migration 001 defines audit_logs idempotently');
assert_true($sqlFile !== false && str_contains($sqlFile, 'CREATE TABLE IF NOT EXISTS audit_logs'), 'docs/database.sql includes audit_logs table');

// 10. Monthly kas summary & duplicate-prevention schema
$rekapSample = build_rekap_kas_map([
    ['bulan_tagihan' => 'Desember', 'jumlah_anggota' => 3, 'jumlah_transaksi' => 3, 'total_nominal' => 45000],
    ['bulan_tagihan' => 'Januari', 'jumlah_anggota' => 2, 'jumlah_transaksi' => 2, 'total_nominal' => 30000],
], get_list_bulan());
assert_true(count($rekapSample['per_bulan']) === 12, 'build_rekap_kas_map() always returns all 12 months');
assert_true($rekapSample['bulan_aktif'] === 2 && $rekapSample['total_bayar_bulanan'] === 5, 'build_rekap_kas_map() calculates active months and total payments');
assert_true($rekapSample['per_bulan'][0]['bulan'] === 'Januari' && $rekapSample['per_bulan'][0]['total_nominal'] === 30000.0, 'build_rekap_kas_map() preserves calendar month ordering');
assert_true($rekapSample['per_bulan'][1]['bulan'] === 'Februari' && $rekapSample['per_bulan'][1]['jumlah_anggota'] === 0, 'build_rekap_kas_map() zero-fills months without payments');

$mig002 = file_get_contents(__DIR__ . '/../docs/migrations/002_unique_uang_kas_nim_bulan.sql');
assert_true($mig002 !== false && str_contains($mig002, 'uq_uang_kas_nim_bulan'), 'Migration 002 defines unique key uq_uang_kas_nim_bulan');
assert_true($sqlFile !== false && str_contains($sqlFile, 'uq_uang_kas_nim_bulan'), 'docs/database.sql defines unique key uq_uang_kas_nim_bulan');

// 11. Master anggota helpers & schema
assert_true(count(get_list_divisi()) >= 5 && in_array('BPH / Pengurus Inti', get_list_divisi(), true), 'get_list_divisi() returns standard UMC divisions');
assert_true(validate_anggota_input('23.01.53.0001', 'Mikhael Putra', 'Jurnalistik') === null, 'validate_anggota_input() accepts valid member');
assert_true(validate_anggota_input('bad-nim', 'Mikhael Putra', 'Jurnalistik') !== null, 'validate_anggota_input() rejects invalid NIM format');
assert_true(validate_anggota_input('23.01.53.0001', '', 'Jurnalistik') !== null, 'validate_anggota_input() rejects empty name');
$badgeAnggota = format_audit_badge('TAMBAH_ANGGOTA');
assert_true($badgeAnggota['label'] === 'Tambah Anggota' && $badgeAnggota['group'] === 'anggota', 'format_audit_badge() maps TAMBAH_ANGGOTA correctly');
$mig003 = file_get_contents(__DIR__ . '/../docs/migrations/003_add_anggota.sql');
assert_true($mig003 !== false && str_contains($mig003, 'CREATE TABLE IF NOT EXISTS anggota'), 'Migration 003 defines anggota table idempotently');
assert_true($sqlFile !== false && str_contains($sqlFile, 'CREATE TABLE IF NOT EXISTS anggota'), 'docs/database.sql includes anggota table');

// 12. Date range normalization & safe SQL sort whitelist
$rangeNormal = normalize_date_range('2026-12-01', '2026-12-31');
assert_true($rangeNormal['dari'] === '2026-12-01' && $rangeNormal['sampai'] === '2026-12-31', 'normalize_date_range() preserves valid ascending range');
$rangeSwapped = normalize_date_range('2026-12-31', '2026-12-01');
assert_true($rangeSwapped['dari'] === '2026-12-01' && $rangeSwapped['sampai'] === '2026-12-31', 'normalize_date_range() swaps reversed date range');
$rangeInvalid = normalize_date_range('not-a-date', '2026-02-30');
assert_true($rangeInvalid['dari'] === '' && $rangeInvalid['sampai'] === '', 'normalize_date_range() strips invalid date strings');

assert_true(resolve_sort_clause('terlama', 'tanggal_bayar') === 'tanggal_bayar ASC, id ASC', 'resolve_sort_clause() handles terlama');
assert_true(resolve_sort_clause('nominal_desc', 'tanggal') === 'nominal DESC, tanggal DESC, id DESC', 'resolve_sort_clause() handles nominal_desc');
assert_true(resolve_sort_clause('nominal_asc', 'tanggal_bayar') === 'nominal ASC, tanggal_bayar ASC, id ASC', 'resolve_sort_clause() handles nominal_asc');
assert_true(resolve_sort_clause('nominal; DROP TABLE users;--', 'tanggal_bayar') === 'tanggal_bayar DESC, id DESC', 'resolve_sort_clause() neutralizes SQLi sort input');
assert_true(resolve_sort_clause('terbaru', 'bad_col; DROP TABLE users') === 'id DESC, id DESC', 'resolve_sort_clause() whitelists date column');

// 13. Pagination, URL builder & Active Filter Chips
assert_true(normalize_limit_view('10') === '10' && normalize_limit_view('25') === '25' && normalize_limit_view('all') === 'all', 'normalize_limit_view() accepts valid options');
assert_true(normalize_limit_view('999') === '50', 'normalize_limit_view() falls back to 50 on invalid value');

$pgNormal = build_pagination(25, 2, '10');
assert_true($pgNormal['total_pages'] === 3 && $pgNormal['current_page'] === 2 && $pgNormal['offset'] === 10 && $pgNormal['from'] === 11 && $pgNormal['to'] === 20, 'build_pagination() calculates page 2 of 3 correctly');
$pgClamped = build_pagination(12, 99, '10');
assert_true($pgClamped['current_page'] === 2 && $pgClamped['from'] === 11 && $pgClamped['to'] === 12, 'build_pagination() clamps out-of-range page to last page');
$pgEmpty = build_pagination(0, 1, '10');
assert_true($pgEmpty['total_pages'] === 1 && $pgEmpty['from'] === 0 && $pgEmpty['to'] === 0, 'build_pagination() handles zero rows safely');
$pgAll = build_pagination(75, 3, 'all');
assert_true($pgAll['per_page'] === 0 && $pgAll['total_pages'] === 1 && $pgAll['from'] === 1 && $pgAll['to'] === 75, 'build_pagination() handles all-rows mode');

$urlClean = build_query_url(['q' => 'UMC', 'bulan' => 'Desember', 'sort' => 'terbaru', 'limit' => '50', 'page_kas' => '1']);
assert_true($urlClean === 'index.php?q=UMC&bulan=Desember', 'build_query_url() strips default sort, limit, and page 1');
$urlRemoved = build_query_url(['q' => 'UMC', 'bulan' => 'Desember', 'limit' => '10', 'page_kas' => '2'], [], ['bulan', 'page_kas']);
assert_true($urlRemoved === 'index.php?q=UMC&limit=10', 'build_query_url() removes specified keys while preserving remaining filters');

$chips = build_active_filter_chips(['q' => 'Budi', 'bulan' => 'Januari', 'jenis' => 'masuk', 'dari' => '2026-01-01', 'sampai' => '', 'sort' => 'nominal_desc', 'limit' => '10'], get_sort_options());
assert_true(count($chips) === 6 && $chips[0]['key'] === 'q' && $chips[2]['value'] === 'Uang Masuk' && !str_contains($chips[1]['remove_url'], 'bulan='), 'build_active_filter_chips() generates accurate chips and individual remove URLs');

// 14. Export CSV filter normalization, summary totals & metadata
$expFiltered = normalize_export_filters([
    'scope'  => 'filtered',
    'q'      => 'Della',
    'bulan'  => 'April',
    'jenis'  => 'keluar',
    'dari'   => '2026-04-30',
    'sampai' => '2026-04-01',
    'sort'   => 'nominal_desc',
]);
assert_true($expFiltered['bulan'] === 'April' && $expFiltered['dari'] === '2026-04-01' && $expFiltered['sampai'] === '2026-04-30', 'normalize_export_filters() validates & normalizes reversed dates');
assert_true(has_export_filters($expFiltered), 'has_export_filters() detects active export filters');

$expAll = normalize_export_filters(['scope' => 'all', 'q' => 'ignored', 'bulan' => 'April']);
assert_true($expAll['q'] === '' && $expAll['bulan'] === '' && !has_export_filters($expAll), 'normalize_export_filters() clears filters when scope=all');

$expSummary = compute_export_summary(
    [['nominal' => 15000], ['nominal' => 25000]],
    [
        ['jenis' => 'masuk', 'nominal' => 100000],
        ['jenis' => 'keluar', 'nominal' => 30000],
    ]
);
assert_true(
    $expSummary['jumlah_kas'] === 2 &&
    $expSummary['total_kas'] === 40000.0 &&
    $expSummary['total_masuk'] === 100000.0 &&
    $expSummary['total_keluar'] === 30000.0 &&
    $expSummary['saldo_bersih'] === 110000.0,
    'compute_export_summary() calculates totals and net balance accurately'
);

$metaFiltered = format_export_filter_metadata($expFiltered);
assert_true(str_contains($metaFiltered, 'Kata Kunci: Della') && str_contains($metaFiltered, 'Bulan Kas: April') && str_contains($metaFiltered, 'Periode: 2026-04-01 s/d 2026-04-30'), 'format_export_filter_metadata() describes active filters');
assert_true(format_export_filter_metadata($expAll) === 'Tanpa Filter (Seluruh Data)', 'format_export_filter_metadata() returns default label when unfiltered');

// 15. Analytics engine (monthly cashflow series, expense category doughnut & CSP)
$series = build_monthly_cashflow_series(
    [
        ['bulan_tagihan' => 'Januari', 'total_nominal' => 50000],
        ['bulan_tagihan' => 'Juni', 'total_nominal' => 30000],
        ['bulan_tagihan' => 'InvalidMonth', 'total_nominal' => 99999],
    ],
    [
        ['bulan_num' => 1, 'jenis' => 'masuk', 'total_nominal' => 100000],
        ['bulan_num' => 1, 'jenis' => 'keluar', 'total_nominal' => 40000],
        ['bulan_num' => 6, 'jenis' => 'keluar', 'total_nominal' => 45000],
        ['bulan_num' => 13, 'jenis' => 'masuk', 'total_nominal' => 500000],
        ['bulan_num' => 0, 'jenis' => 'keluar', 'total_nominal' => 500000],
    ],
    get_list_bulan()
);
assert_true(count($series['labels']) === 12 && $series['labels'][0] === 'Jan' && $series['labels'][11] === 'Des', 'build_monthly_cashflow_series() returns 12 short month labels');
assert_true($series['kas'][0] === 50000.0 && $series['masuk'][0] === 100000.0 && $series['keluar'][0] === 40000.0 && $series['net'][0] === 110000.0, 'build_monthly_cashflow_series() computes January totals and net cashflow accurately');
assert_true($series['kas'][5] === 30000.0 && $series['keluar'][5] === 45000.0 && $series['net'][5] === -15000.0, 'build_monthly_cashflow_series() handles negative net cashflow and ignores invalid months');

$breakdown = build_expense_category_breakdown([
    ['kategori' => 'Konsumsi', 'total_nominal' => 50000, 'jumlah_transaksi' => 2],
    ['kategori' => 'Peralatan', 'total_nominal' => 120000, 'jumlah_transaksi' => 1],
    ['kategori' => 'Transportasi', 'total_nominal' => 30000, 'jumlah_transaksi' => 3],
    ['kategori' => 'ATK', 'total_nominal' => 20000, 'jumlah_transaksi' => 2],
    ['kategori' => 'Dokumentasi', 'total_nominal' => 80000, 'jumlah_transaksi' => 1],
    ['kategori' => '', 'total_nominal' => 99999, 'jumlah_transaksi' => 1],
    ['kategori' => 'Nol', 'total_nominal' => 0, 'jumlah_transaksi' => 1],
], 4);
assert_true(
    $breakdown['labels'] === ['Peralatan', 'Dokumentasi', 'Konsumsi', 'Lainnya'] &&
    $breakdown['values'] === [120000.0, 80000.0, 50000.0, 50000.0] &&
    $breakdown['counts'] === [1, 1, 2, 5] &&
    $breakdown['total'] === 300000.0,
    'build_expense_category_breakdown() sorts descending, rolls overflow into Lainnya, and ignores empty/zero rows'
);

$emptyBreakdown = build_expense_category_breakdown([]);
assert_true($emptyBreakdown['labels'] === [] && $emptyBreakdown['total'] === 0.0, 'build_expense_category_breakdown() handles empty dataset safely');

$secSrc = file_get_contents(__DIR__ . '/../src/config/security.php');
assert_true(
    str_contains($secSrc, 'https://cdn.jsdelivr.net') && str_contains($secSrc, "img-src 'self' data: blob:"),
    'security.php CSP allows jsDelivr Chart.js script and canvas data/blob img-src'
);

// 16. Official Printable Report helpers & CETAK_LAPORAN audit badge
$fixedTs = strtotime('2026-12-30 09:15:00');
assert_true(build_report_document_number($fixedTs, 'filtered') === 'UMC/KEU/2026/12/FLT-202612300915', 'build_report_document_number() formats filtered document code');
assert_true(build_report_document_number($fixedTs, 'all') === 'UMC/KEU/2026/12/ALL-202612300915', 'build_report_document_number() formats full-scope document code');
assert_true(format_tanggal_indonesia('2026-12-30') === '30 Desember 2026', 'format_tanggal_indonesia() formats December date in Indonesian');
assert_true(format_tanggal_indonesia('2026-01-05') === '5 Januari 2026', 'format_tanggal_indonesia() removes leading zero on day');
assert_true(format_tanggal_indonesia('invalid-date') === 'invalid-date', 'format_tanggal_indonesia() falls back gracefully on invalid date');

$badgePrint = format_audit_badge('CETAK_LAPORAN');
assert_true($badgePrint['label'] === 'Cetak PDF' && $badgePrint['group'] === 'export', 'format_audit_badge() maps CETAK_LAPORAN correctly');

// 17. Budgeting (Anggaran Bulanan) validation, threshold alerts, monitoring & schema
$bulanList = get_list_bulan();
assert_true(validate_anggaran_input('Konsumsi', 'Juli', 2026, 150000, $bulanList) === null, 'validate_anggaran_input() accepts valid budget');
assert_true(validate_anggaran_input('', 'Juli', 2026, 150000, $bulanList) !== null, 'validate_anggaran_input() rejects empty category');
assert_true(validate_anggaran_input('Konsumsi', 'InvalidBulan', 2026, 150000, $bulanList) !== null, 'validate_anggaran_input() rejects invalid month');
assert_true(validate_anggaran_input('Konsumsi', 'Juli', 1999, 150000, $bulanList) !== null, 'validate_anggaran_input() rejects out-of-range year');
assert_true(validate_anggaran_input('Konsumsi', 'Juli', 2026, 0, $bulanList) !== null, 'validate_anggaran_input() rejects non-positive limit');

$stAman = evaluate_budget_status(50000, 100000);
assert_true($stAman['level'] === 'aman' && $stAman['persen'] === 50.0 && $stAman['sisa'] === 50000.0 && $stAman['bar_class'] === 'bg-success', 'evaluate_budget_status() classifies <80% as aman');

$stWarn = evaluate_budget_status(80000, 100000);
assert_true($stWarn['level'] === 'peringatan' && $stWarn['persen'] === 80.0 && $stWarn['bar_class'] === 'bg-warning', 'evaluate_budget_status() classifies 80% as peringatan (yellow)');

$stExact = evaluate_budget_status(100000, 100000);
assert_true($stExact['level'] === 'peringatan' && $stExact['persen'] === 100.0 && $stExact['sisa'] === 0.0, 'evaluate_budget_status() classifies exact 100% as peringatan');

$stOver = evaluate_budget_status(125000, 100000);
assert_true($stOver['level'] === 'melebihi' && $stOver['persen'] === 125.0 && $stOver['bar_width'] === 100.0 && $stOver['sisa'] === -25000.0 && $stOver['bar_class'] === 'bg-danger', 'evaluate_budget_status() classifies >100% as melebihi (red) with capped bar width');

$bm = build_budget_monitoring_items(
    [
        ['id' => 1, 'kategori' => 'ATK', 'bulan' => 'Juli', 'tahun' => 2026, 'batas_nominal' => 100000, 'catatan' => 'Alat tulis'],
        ['id' => 2, 'kategori' => 'Konsumsi', 'bulan' => 'Juli', 'tahun' => 2026, 'batas_nominal' => 50000, 'catatan' => 'Rapat'],
        ['id' => 3, 'kategori' => 'Peralatan', 'bulan' => 'Juli', 'tahun' => 2026, 'batas_nominal' => 100000, 'catatan' => 'Kamera'],
    ],
    [
        ['kategori' => 'konsumsi', 'bulan_num' => 7, 'tahun' => 2026, 'total_nominal' => 60000],
        ['kategori' => 'Peralatan', 'bulan_num' => 7, 'tahun' => 2026, 'total_nominal' => 85000],
        ['kategori' => 'ATK', 'bulan_num' => 7, 'tahun' => 2026, 'total_nominal' => 20000],
    ],
    $bulanList
);
assert_true(
    count($bm['items']) === 3 &&
    $bm['items'][0]['kategori'] === 'Konsumsi' && $bm['items'][0]['level'] === 'melebihi' &&
    $bm['items'][1]['kategori'] === 'Peralatan' && $bm['items'][1]['level'] === 'peringatan' &&
    $bm['items'][2]['kategori'] === 'ATK' && $bm['items'][2]['level'] === 'aman' &&
    $bm['summary']['count_melebihi'] === 1 &&
    $bm['summary']['count_peringatan'] === 1 &&
    $bm['summary']['count_aman'] === 1 &&
    $bm['summary']['total_anggaran'] === 250000.0 &&
    $bm['summary']['total_realisasi'] === 165000.0,
    'build_budget_monitoring_items() matches case-insensitively, sorts by severity, and summarizes totals'
);

$badgeAng = format_audit_badge('TAMBAH_ANGGARAN');
assert_true($badgeAng['label'] === 'Tambah Anggaran' && $badgeAng['group'] === 'anggaran', 'format_audit_badge() maps TAMBAH_ANGGARAN correctly');

$mig004 = file_get_contents(__DIR__ . '/../docs/migrations/004_add_anggaran.sql');
$dbSql004 = file_get_contents(__DIR__ . '/../docs/database.sql');
assert_true(str_contains($mig004, 'CREATE TABLE IF NOT EXISTS anggaran_bulanan') && str_contains($mig004, 'uq_anggaran_kategori_bulan_tahun'), 'Migration 004 defines anggaran_bulanan idempotently with unique key');
assert_true(str_contains($dbSql004, 'CREATE TABLE IF NOT EXISTS anggaran_bulanan') && str_contains($dbSql004, 'uq_anggaran_kategori_bulan_tahun'), 'docs/database.sql includes anggaran_bulanan table');

// 18. Smart Finance Insight (Weighted Cashflow Forecast, Runway & Anomaly Detection)
$fcSurplus = compute_weighted_cashflow_forecast(
    [
        'kas'    => [50000, 100000, 150000, 0],
        'masuk'  => [0, 0, 0, 0],
        'keluar' => [20000, 40000, 60000, 0],
    ],
    500000
);
// Weights 1, 2, 3 (sum=6): inflow=(50k*1 + 100k*2 + 150k*3)/6 = 700k/6 = 116666.67; outflow=280k/6=46666.67; net=70000
assert_true(
    $fcSurplus['active_months'] === 3 &&
    $fcSurplus['trend'] === 'surplus' &&
    $fcSurplus['projected_net'] === 70000.0 &&
    $fcSurplus['projected_next_balance'] === 570000.0 &&
    $fcSurplus['runway_months'] === 10.7,
    'compute_weighted_cashflow_forecast() calculates weighted moving average surplus and runway accurately'
);

$fcDeficit = compute_weighted_cashflow_forecast(
    [
        'kas'    => [20000, 20000],
        'masuk'  => [0, 0],
        'keluar' => [100000, 100000],
    ],
    250000
);
assert_true(
    $fcDeficit['trend'] === 'defisit' &&
    $fcDeficit['projected_net'] === -80000.0 &&
    $fcDeficit['projected_next_balance'] === 170000.0 &&
    $fcDeficit['runway_months'] === 2.5,
    'compute_weighted_cashflow_forecast() detects deficit trend and computes burn runway'
);

$fcEmpty = compute_weighted_cashflow_forecast(['kas' => [0, 0], 'masuk' => [0, 0], 'keluar' => [0, 0]], 125000);
assert_true(
    $fcEmpty['active_months'] === 0 &&
    $fcEmpty['runway_months'] === null &&
    $fcEmpty['projected_next_balance'] === 125000.0,
    'compute_weighted_cashflow_forecast() handles empty activity history safely'
);

$anomCat = detect_expense_anomalies([
    ['id' => 1, 'kategori' => 'Konsumsi', 'nominal' => 15000, 'tanggal' => '2026-08-01', 'deskripsi' => 'Snack 1'],
    ['id' => 2, 'kategori' => 'Konsumsi', 'nominal' => 16000, 'tanggal' => '2026-08-02', 'deskripsi' => 'Snack 2'],
    ['id' => 3, 'kategori' => 'Konsumsi', 'nominal' => 14000, 'tanggal' => '2026-08-03', 'deskripsi' => 'Snack 3'],
    ['id' => 4, 'kategori' => 'Konsumsi', 'nominal' => 250000, 'tanggal' => '2026-08-04', 'deskripsi' => 'Catering Ekstrem'],
]);
assert_true(
    count($anomCat['anomalies']) === 1 &&
    $anomCat['anomalies'][0]['id'] === 4 &&
    isset($anomCat['anomaly_ids'][4]) &&
    !isset($anomCat['anomaly_ids'][1]),
    'detect_expense_anomalies() flags extreme category outlier without false positives on baseline rows'
);

$anomGlobal = detect_expense_anomalies([
    ['id' => 10, 'kategori' => 'ATK', 'nominal' => 10000, 'tanggal' => '2026-08-01', 'deskripsi' => 'Pulpen'],
    ['id' => 11, 'kategori' => 'Parkir', 'nominal' => 12000, 'tanggal' => '2026-08-02', 'deskripsi' => 'Parkir'],
    ['id' => 12, 'kategori' => 'Print', 'nominal' => 11000, 'tanggal' => '2026-08-03', 'deskripsi' => 'Proposal'],
    ['id' => 13, 'kategori' => 'Kamera', 'nominal' => 200000, 'tanggal' => '2026-08-04', 'deskripsi' => 'Lensa'],
]);
assert_true(
    count($anomGlobal['anomalies']) === 1 &&
    $anomGlobal['anomalies'][0]['id'] === 13,
    'detect_expense_anomalies() flags extreme cross-category global outlier'
);

$anomUniform = detect_expense_anomalies([
    ['id' => 20, 'kategori' => 'Konsumsi', 'nominal' => 50000, 'tanggal' => '2026-08-01', 'deskripsi' => 'A'],
    ['id' => 21, 'kategori' => 'Konsumsi', 'nominal' => 50000, 'tanggal' => '2026-08-02', 'deskripsi' => 'B'],
    ['id' => 22, 'kategori' => 'Konsumsi', 'nominal' => 50000, 'tanggal' => '2026-08-03', 'deskripsi' => 'C'],
]);
assert_true(count($anomUniform['anomalies']) === 0, 'detect_expense_anomalies() produces zero anomalies on uniform expenses');

// 19. Strict CSP & QA static checks (zero inline JS/event handlers, migrations 001-004, Apache/htaccess guards)
$phpViewFiles = array_merge(
    glob(__DIR__ . '/../src/*.php') ?: [],
    glob(__DIR__ . '/../src/partials/*.php') ?: []
);
$inlineViolations = [];
foreach ($phpViewFiles as $vf) {
    $src = file_get_contents($vf);
    if (preg_match('/<script(?![^>]*(?:\bsrc=|\btype="application\/json"))/i', $src)) {
        $inlineViolations[] = basename($vf) . ' (<script>)';
    }
    if (preg_match('/\bon(?:click|submit|change|input|load|error)\s*=/i', $src)) {
        $inlineViolations[] = basename($vf) . ' (inline event handler)';
    }
}
assert_true(empty($inlineViolations), 'All PHP views have zero inline <script> blocks or inline JS event handlers' . (empty($inlineViolations) ? '' : ': ' . implode(', ', $inlineViolations)));

$requiredMigrations = [
    '001_add_audit_logs.sql',
    '002_unique_uang_kas_nim_bulan.sql',
    '003_add_anggota.sql',
    '004_add_anggaran.sql',
];
$allMigExist = true;
foreach ($requiredMigrations as $mf) {
    $path = __DIR__ . '/../docs/migrations/' . $mf;
    if (!is_file($path) || filesize($path) === 0) {
        $allMigExist = false;
    }
}
assert_true($allMigExist, 'All sequential SQL migrations (001-004) exist and are non-empty');

$htaccessDirs = ['config', 'includes', 'partials'];
$allHtaccessOk = true;
foreach ($htaccessDirs as $dir) {
    $htPath = __DIR__ . '/../src/' . $dir . '/.htaccess';
    $htContent = is_file($htPath) ? (string)file_get_contents($htPath) : '';
    if (!str_contains($htContent, 'Require all denied')) {
        $allHtaccessOk = false;
    }
}
assert_true($allHtaccessOk, 'src/config, src/includes, and src/partials each have .htaccess with Require all denied');

$apacheSec = file_get_contents(__DIR__ . '/../docker/apache/security.conf');
assert_true(
    str_contains($apacheSec, 'includes') && str_contains($apacheSec, 'partials') && str_contains($apacheSec, 'config') && str_contains($apacheSec, 'setup_users.php'),
    'docker/apache/security.conf protects config, includes, partials, and setup_users.php'
);

// 20. Release v1.0.0 artifacts & metadata checks
$verContent = trim((string)file_get_contents(__DIR__ . '/../VERSION'));
assert_true($verContent === '1.0.0', 'VERSION file specifies 1.0.0');

$changelog = (string)file_get_contents(__DIR__ . '/../CHANGELOG.md');
assert_true(str_contains($changelog, '[1.0.0]') && str_contains($changelog, 'Smart Finance Insight'), 'CHANGELOG.md documents v1.0.0 release');

$bundleSql = (string)file_get_contents(__DIR__ . '/../docs/migrations/all_migrations_v1.0.0.sql');
assert_true(
    str_contains($bundleSql, 'audit_logs') &&
    str_contains($bundleSql, 'uq_uang_kas_nim_bulan') &&
    str_contains($bundleSql, 'anggota') &&
    str_contains($bundleSql, 'anggaran_bulanan'),
    'all_migrations_v1.0.0.sql bundles all 4 migrations idempotently'
);

$hostingGuide = (string)file_get_contents(__DIR__ . '/../docs/PANDUAN_UPDATE_HOSTING.md');
assert_true(str_contains($hostingGuide, 'all_migrations_v1.0.0.sql') && str_contains($hostingGuide, 'Backup DB'), 'docs/PANDUAN_UPDATE_HOSTING.md provides safe production update steps');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
