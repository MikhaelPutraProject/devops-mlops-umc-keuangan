<?php
// src/index.php
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

require_role(['bendahara', 'ketua']);

$role = $_SESSION['role'];
$user_id = (int) $_SESSION['user_id'];
$list_bulan = get_list_bulan();
$flash = get_flash_messages();
$pesan_sukses = $flash['sukses'];
$pesan_error = $flash['error'];

// 1. Fitur Export Excel / CSV (Bendahara & Ketua: laporan terfilter/penuh & daftar Master Anggota)
if (isset($_GET['export'])) {
    if ($_GET['export'] === 'excel') {
        export_laporan_csv($pdo, $_GET);
    } elseif ($_GET['export'] === 'anggota') {
        export_anggota_csv($pdo);
    }
}

// 2. Proses Ganti Password (Semua Role), Backup SQL, & CRUD (Khusus Bendahara via POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_dashboard_post($pdo, $user_id, $list_bulan);
}

// 3. Ringkasan Saldo Utama & Daftar Data Terfilter
$ringkasan = get_ringkasan_saldo($pdo);

$keyword = trim($_GET['q'] ?? '');
$filter_bulan = trim($_GET['bulan'] ?? '');
$filter_jenis = trim($_GET['jenis'] ?? '');
$limit_options = get_limit_options();
$limit_view = normalize_limit_view(trim($_GET['limit'] ?? '50'));

$date_range = normalize_date_range(trim($_GET['dari'] ?? ''), trim($_GET['sampai'] ?? ''));
$tanggal_dari = $date_range['dari'];
$tanggal_sampai = $date_range['sampai'];

$sort_options = get_sort_options();
$raw_sort = trim($_GET['sort'] ?? 'terbaru');
$sort = array_key_exists($raw_sort, $sort_options) ? $raw_sort : 'terbaru';

$page_kas = max(1, (int)($_GET['page_kas'] ?? 1));
$page_trx = max(1, (int)($_GET['page_trx'] ?? 1));

$kas_result = get_daftar_kas_paginated($pdo, $keyword, $filter_bulan, $limit_view, $page_kas, $tanggal_dari, $tanggal_sampai, $sort);
$daftar_kas = $kas_result['rows'];
$pagination_kas = $kas_result['pagination'];

$trx_result = get_daftar_transaksi_paginated($pdo, $keyword, $filter_jenis, $limit_view, $page_trx, $tanggal_dari, $tanggal_sampai, $sort);
$daftar_transaksi = $trx_result['rows'];
$pagination_trx = $trx_result['pagination'];

$current_filters = [
    'q'        => $keyword,
    'bulan'    => $filter_bulan,
    'jenis'    => $filter_jenis,
    'dari'     => $tanggal_dari,
    'sampai'   => $tanggal_sampai,
    'sort'     => $sort,
    'limit'    => $limit_view,
    'page_kas' => (string)$pagination_kas['current_page'],
    'page_trx' => (string)$pagination_trx['current_page'],
];
$active_filter_chips = build_active_filter_chips($current_filters, $sort_options);
$has_active_filter = !empty($active_filter_chips);

$rekap_kas = get_rekap_kas_bulanan($pdo, $list_bulan);
$chart_analytics = get_dashboard_analytics($pdo, $list_bulan, $tanggal_dari, $tanggal_sampai);
$daftar_anggaran = get_daftar_anggaran($pdo);
$budget_monitoring = get_budget_monitoring($pdo, $list_bulan);
$smart_insights = get_smart_finance_insights($pdo, $chart_analytics['monthly'] ?? [], (float)($ringkasan['saldo_akhir'] ?? 0));
$anomaly_ids = $smart_insights['anomaly_ids'] ?? [];
$daftar_anggota = get_daftar_anggota($pdo);
$daftar_anggota_aktif = get_daftar_anggota($pdo, true);
$list_divisi = get_list_divisi();
$daftar_audit = get_audit_logs($pdo, 100);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMC Finance Hub — Sistem Manajemen Keuangan Gen Z</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php require __DIR__ . '/partials/navbar.php'; ?>

<div class="container py-4">
    <?php require __DIR__ . '/partials/stat_cards.php'; ?>
    <?php require __DIR__ . '/partials/rekap_kas.php'; ?>
    <?php require __DIR__ . '/partials/charts.php'; ?>
    <?php require __DIR__ . '/partials/budget_alerts.php'; ?>
    <?php require __DIR__ . '/partials/smart_insights.php'; ?>

    <!-- Bar Pencarian, Filter Rentang Tanggal, Sorting, Active Filter Chips, & Tambah Data -->
    <div class="bento-card p-3 p-md-4 mb-4">
        <form method="GET" action="index.php" class="row g-2 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label small text-secondary mb-1" for="filterKeyword">Pencarian</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary" style="border-radius:14px 0 0 14px;">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="filterKeyword" name="q" class="form-control" style="border-radius:0 14px 14px 0;" placeholder="Nama, NIM, kategori..." value="<?= e($keyword) ?>">
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label small text-secondary mb-1" for="filterBulan">Bulan Kas</label>
                <select id="filterBulan" name="bulan" class="form-select">
                    <option value="">📅 Semua Bulan</option>
                    <?php foreach ($list_bulan as $b): ?>
                        <option value="<?= e($b) ?>" <?= $filter_bulan === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label small text-secondary mb-1" for="filterJenis">Arus Kas</label>
                <select id="filterJenis" name="jenis" class="form-select">
                    <option value="">🔄 Semua Arus</option>
                    <option value="masuk" <?= $filter_jenis === 'masuk' ? 'selected' : '' ?>>🟢 Uang Masuk</option>
                    <option value="keluar" <?= $filter_jenis === 'keluar' ? 'selected' : '' ?>>🔴 Uang Keluar</option>
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label small text-secondary mb-1" for="filterSort">Urutkan</label>
                <select id="filterSort" name="sort" class="form-select">
                    <?php foreach ($sort_options as $sortKey => $sortLabel): ?>
                        <option value="<?= e($sortKey) ?>" <?= $sort === $sortKey ? 'selected' : '' ?>><?= e($sortLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-1">
                <label class="form-label small text-secondary mb-1" for="filterLimit">Batas</label>
                <select id="filterLimit" name="limit" class="form-select">
                    <?php foreach ($limit_options as $limKey => $limLabel): ?>
                        <option value="<?= e($limKey) ?>" <?= $limit_view === $limKey ? 'selected' : '' ?>><?= e($limLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-2">
                <?php if ($role === 'bendahara'): ?>
                    <button type="button" class="btn btn-neon w-100" data-bs-toggle="modal" data-bs-target="#modalTambah">
                        <i class="bi bi-plus-circle-fill me-1"></i> Tambah Data
                    </button>
                <?php else: ?>
                    <a href="index.php" class="btn btn-outline-secondary w-100 rounded-4 py-2">Reset Filter</a>
                <?php endif; ?>
            </div>

            <!-- Baris 2: Filter Rentang Tanggal & Aksi Terapkan/Reset -->
            <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label small text-secondary mb-1" for="filterDari">Dari Tanggal</label>
                <input type="date" id="filterDari" name="dari" class="form-control" value="<?= e($tanggal_dari) ?>">
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label small text-secondary mb-1" for="filterSampai">Sampai Tanggal</label>
                <input type="date" id="filterSampai" name="sampai" class="form-control" value="<?= e($tanggal_sampai) ?>">
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <button type="submit" class="btn btn-outline-light w-100 rounded-4 py-2" title="Terapkan Filter & Urutan">
                    <i class="bi bi-funnel-fill me-1"></i> Terapkan
                </button>
            </div>
            <?php if ($has_active_filter): ?>
            <div class="col-6 col-md-2 col-lg-2">
                <a href="index.php" class="btn btn-outline-secondary w-100 rounded-4 py-2">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            </div>
            <?php endif; ?>
        </form>

        <?php if (!empty($active_filter_chips)): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 pt-3 mt-3 border-top border-secondary border-opacity-25" id="activeFilterChips">
            <span class="text-secondary small fw-semibold me-1">
                <i class="bi bi-sliders2 me-1 text-info"></i>Filter Aktif:
            </span>
            <?php foreach ($active_filter_chips as $chip): ?>
                <a href="<?= e($chip['remove_url']) ?>"
                   class="filter-chip"
                   data-filter-chip="<?= e($chip['key']) ?>"
                   title="Klik untuk menghapus filter <?= e($chip['label']) ?>">
                    <span class="text-secondary"><?= e($chip['label']) ?>:</span>
                    <strong class="text-white"><?= e($chip['value']) ?></strong>
                    <i class="bi bi-x-circle-fill text-danger ms-1"></i>
                </a>
            <?php endforeach; ?>
            <a href="index.php" class="btn btn-link btn-sm text-decoration-none text-secondary p-0 ms-1">
                Hapus Semua
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Tabel Data Uang Kas & Arus Kas -->
    <div class="row g-4">
        <!-- Tabel Uang Kas Anggota -->
        <div class="col-lg-6">
            <div class="bento-card p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-white">
                        <i class="bi bi-person-vcard-fill text-info me-2"></i>Data Pembayaran Uang Kas
                    </h6>
                    <span class="badge bg-info bg-opacity-10 text-info rounded-pill"><?= (int)$pagination_kas['total_rows'] ?> Data</span>
                </div>
                <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small">
                                <th>Anggota</th>
                                <th>Bulan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_kas)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-5">Belum ada data uang kas yang sesuai filter.</td></tr>
                            <?php else: ?>
                                <?php foreach ($daftar_kas as $kas): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-white small"><?= e($kas['nama_anggota']) ?></div>
                                        <div class="text-secondary" style="font-size: 0.74rem;">
                                            <?= e($kas['nim_anggota']) ?> • <?= e($kas['tanggal_bayar']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary bg-opacity-25 text-info rounded-pill px-2"><?= e($kas['bulan_tagihan']) ?></span>
                                    </td>
                                    <td class="text-end fw-bold text-info">+<?= format_rupiah((float)$kas['nominal']) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-light border-0 js-detail-btn"
                                                data-header="Uang Kas Anggota"
                                                data-judul="<?= e($kas['nama_anggota']) ?> (<?= e($kas['nim_anggota']) ?>)"
                                                data-sub="Bulan Tagihan: <?= e($kas['bulan_tagihan']) ?>"
                                                data-nominal="<?= format_rupiah((float)$kas['nominal']) ?>"
                                                data-tanggal="<?= e($kas['tanggal_bayar']) ?>"
                                                data-ket="<?= e($kas['keterangan']) ?>"
                                                title="Lihat Detail Lengkap">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if ($role === 'bendahara'): ?>
                                            <button type="button" class="btn btn-outline-warning border-0 js-edit-kas-btn"
                                                data-id="<?= (int)$kas['id'] ?>"
                                                data-nim="<?= e($kas['nim_anggota']) ?>"
                                                data-nama="<?= e($kas['nama_anggota']) ?>"
                                                data-bulan="<?= e($kas['bulan_tagihan']) ?>"
                                                data-nominal="<?= (float)$kas['nominal'] ?>"
                                                data-tanggal="<?= e($kas['tanggal_bayar']) ?>"
                                                data-ket="<?= e($kas['keterangan']) ?>"
                                                title="Edit Data">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger border-0 js-hapus-btn"
                                                data-tipe="kas"
                                                data-id="<?= (int)$kas['id'] ?>"
                                                data-info="Uang Kas: <?= e($kas['nama_anggota']) ?> (<?= e($kas['bulan_tagihan']) ?>)"
                                                title="Hapus Data">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                $pagination_meta = $pagination_kas;
                $page_param = 'page_kas';
                require __DIR__ . '/partials/pagination.php';
                ?>
            </div>
        </div>

        <!-- Tabel Transaksi Arus Kas Umum -->
        <div class="col-lg-6">
            <div class="bento-card p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-white">
                        <i class="bi bi-bar-chart-steps text-success me-2"></i>Data Arus Kas (Uang Masuk & Keluar)
                    </h6>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill"><?= (int)$pagination_trx['total_rows'] ?> Data</span>
                </div>
                <div class="table-responsive flex-grow-1" style="max-height: 460px; overflow-y: auto;">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small">
                                <th>Arus</th>
                                <th>Kategori & Deskripsi</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_transaksi)): ?>
                                <tr><td colspan="4" class="text-center text-secondary py-5">Belum ada transaksi yang sesuai filter.</td></tr>
                            <?php else: ?>
                                <?php foreach ($daftar_transaksi as $trx): ?>
                                <tr>
                                    <td>
                                        <?php if ($trx['jenis'] === 'masuk'): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success rounded-pill px-2">MASUK</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-25 text-danger rounded-pill px-2">KELUAR</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $anom_reason = ($trx['jenis'] === 'keluar') ? ($anomaly_ids[(int)$trx['id']] ?? null) : null; ?>
                                        <div class="fw-semibold text-white small d-flex flex-wrap align-items-center gap-1">
                                            <span><?= e($trx['kategori']) ?></span>
                                            <?php if ($anom_reason !== null): ?>
                                                <span class="badge bg-warning bg-opacity-25 text-warning rounded-pill js-anomaly-badge"
                                                    data-anomaly-id="<?= (int)$trx['id'] ?>"
                                                    title="<?= e($anom_reason) ?>"
                                                    style="font-size: 0.68rem;">
                                                    <i class="bi bi-exclamation-diamond-fill me-1" aria-hidden="true"></i>Perlu Review
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-secondary text-truncate" style="max-width: 190px; font-size: 0.74rem;">
                                            <?= e($trx['tanggal']) ?> • <?= e($trx['deskripsi']) ?>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold <?= $trx['jenis'] === 'masuk' ? 'text-success' : 'text-danger' ?>">
                                        <?= $trx['jenis'] === 'masuk' ? '+' : '-' ?><?= format_rupiah((float)$trx['nominal']) ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-light border-0 js-detail-btn"
                                                data-header="Transaksi Arus Kas (<?= strtoupper(e($trx['jenis'])) ?>)"
                                                data-judul="<?= e($trx['kategori']) ?>"
                                                data-sub="Jenis: Uang <?= ucfirst(e($trx['jenis'])) ?>"
                                                data-nominal="<?= format_rupiah((float)$trx['nominal']) ?>"
                                                data-tanggal="<?= e($trx['tanggal']) ?>"
                                                data-ket="<?= e($trx['deskripsi']) ?>"
                                                title="Lihat Detail Lengkap">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if ($role === 'bendahara'): ?>
                                            <button type="button" class="btn btn-outline-warning border-0 js-edit-trx-btn"
                                                data-id="<?= (int)$trx['id'] ?>"
                                                data-jenis="<?= e($trx['jenis']) ?>"
                                                data-kategori="<?= e($trx['kategori']) ?>"
                                                data-nominal="<?= (float)$trx['nominal'] ?>"
                                                data-tanggal="<?= e($trx['tanggal']) ?>"
                                                data-deskripsi="<?= e($trx['deskripsi']) ?>"
                                                title="Edit Transaksi">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger border-0 js-hapus-btn"
                                                data-tipe="transaksi"
                                                data-id="<?= (int)$trx['id'] ?>"
                                                data-info="Transaksi: <?= e($trx['kategori']) ?>"
                                                title="Hapus Transaksi">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                $pagination_meta = $pagination_trx;
                $page_param = 'page_trx';
                require __DIR__ . '/partials/pagination.php';
                ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/modals.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="assets/js/dashboard.js"></script>
<script src="assets/js/charts.js"></script>
</body>
</html>