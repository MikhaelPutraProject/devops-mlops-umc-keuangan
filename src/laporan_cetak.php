<?php
// src/laporan_cetak.php
// Halaman Laporan Keuangan Resmi UKM UMC siap cetak / Simpan PDF (A4)
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

require_role(['bendahara', 'ketua']);

$role = (string)($_SESSION['role'] ?? 'unknown');
$nama_pencetak = (string)($_SESSION['nama_lengkap'] ?? 'Pengguna UMC');

$filters = normalize_export_filters($_GET);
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
$ringkasan_global = get_ringkasan_saldo($pdo);
$filter_meta = format_export_filter_metadata($filters);
$doc_number = build_report_document_number(null, $filters['scope']);
$tanggal_cetak_id = format_tanggal_indonesia(date('Y-m-d'));
$waktu_cetak = date('H:i:s');

log_audit(
    $pdo,
    isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
    (string)($_SESSION['username'] ?? 'unknown'),
    $role,
    'CETAK_LAPORAN',
    'laporan',
    null,
    "Membuka laporan cetak resmi {$doc_number} ({$filter_meta})"
);

$back_url = build_query_url([
    'q'      => $filters['q'],
    'bulan'  => $filters['bulan'],
    'jenis'  => $filters['jenis'],
    'dari'   => $filters['dari'],
    'sampai' => $filters['sampai'],
    'sort'   => $filters['sort'],
]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan Resmi UKM UMC — <?= e($doc_number) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/print_report.css" rel="stylesheet">
</head>
<body>

<!-- Toolbar Layar (Otomatis disembunyikan saat dicetak) -->
<div class="report-toolbar py-3 no-print">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= e($back_url) ?>" class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
            </a>
            <?php if ($is_filtered): ?>
                <a href="laporan_cetak.php?scope=all" class="btn btn-sm btn-outline-info rounded-pill px-3">
                    <i class="bi bi-layers me-1"></i>Tampilkan Seluruh Data
                </a>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-secondary small d-none d-md-inline">
                Gunakan tujuan printer <strong>Save as PDF</strong> untuk menyimpan dokumen A4
            </span>
            <button type="button" id="btnPrintReport" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                <i class="bi bi-printer-fill me-1"></i>Cetak / Simpan PDF
            </button>
        </div>
    </div>
</div>

<!-- Lembar Dokumen Resmi A4 -->
<main class="report-canvas">
    <article class="report-sheet" id="officialReportSheet">
        <!-- Kop Surat Resmi UKM UMC -->
        <header class="letterhead">
            <div class="letterhead-emblem" aria-hidden="true">UMC</div>
            <div class="letterhead-text">
                <h1>UNIT KEGIATAN MAHASISWA — UNISBANK MEDIA CENTER (UMC)</h1>
                <p class="org-sub">UNIVERSITAS STIKUBANK (UNISBANK) SEMARANG</p>
                <p class="org-addr">Jl. Tri Lomba Juang No. 1, Mugassari, Semarang &middot; Sistem Keuangan Resmi: umcproject.web.id</p>
            </div>
        </header>

        <!-- Judul & Nomor Dokumen -->
        <section class="report-title-block">
            <h2>Laporan Keuangan Resmi Organisasi</h2>
            <div class="report-doc-number" id="reportDocNumber">Nomor Dokumen: <?= e($doc_number) ?></div>
        </section>

        <!-- Metadata Cetak & Filter -->
        <section class="meta-grid" aria-label="Metadata Laporan">
            <div class="meta-item"><strong>Cakupan Data:</strong> <span><?= $is_filtered ? 'Data Terfilter' : 'Seluruh Data' ?></span></div>
            <div class="meta-item"><strong>Tanggal Cetak:</strong> <span><?= e($tanggal_cetak_id) ?>, <?= e($waktu_cetak) ?> WIB</span></div>
            <div class="meta-item"><strong>Filter Aktif:</strong> <span><?= e($filter_meta) ?></span></div>
            <div class="meta-item"><strong>Dicetak Oleh:</strong> <span><?= e($nama_pencetak) ?> (<?= e(ucfirst($role)) ?>)</span></div>
        </section>

        <!-- I. Ringkasan Keuangan Periode -->
        <h3 class="section-heading">I. Ringkasan Keuangan <?= $is_filtered ? 'Periode Terfilter' : 'Keseluruhan' ?></h3>
        <section class="summary-grid" aria-label="Ringkasan Keuangan">
            <div class="summary-box">
                <div class="summary-label">Total Uang Kas</div>
                <div class="summary-value"><?= e(format_rupiah($summary['total_kas'])) ?></div>
                <div class="summary-sub"><?= (int)$summary['jumlah_kas'] ?> pembayaran anggota</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Uang Masuk Lain</div>
                <div class="summary-value"><?= e(format_rupiah($summary['total_masuk'])) ?></div>
                <div class="summary-sub"><?= (int)$summary['jumlah_masuk'] ?> transaksi masuk</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Uang Keluar</div>
                <div class="summary-value"><?= e(format_rupiah($summary['total_keluar'])) ?></div>
                <div class="summary-sub"><?= (int)$summary['jumlah_keluar'] ?> transaksi keluar</div>
            </div>
            <div class="summary-box summary-highlight">
                <div class="summary-label">Saldo Bersih Laporan</div>
                <div class="summary-value"><?= e(format_rupiah($summary['saldo_bersih'])) ?></div>
                <div class="summary-sub">
                    <?php if ($is_filtered): ?>
                        Saldo Aktif Global: <?= e(format_rupiah((float)$ringkasan_global['saldo_akhir'])) ?>
                    <?php else: ?>
                        Posisi Kas Aktif UMC
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- II. Rincian Pembayaran Uang Kas Anggota -->
        <h3 class="section-heading">II. Rincian Pembayaran Uang Kas Anggota</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 34px;" class="text-center">No</th>
                    <th style="width: 86px;">Tanggal</th>
                    <th style="width: 105px;">NIM</th>
                    <th>Nama Anggota</th>
                    <th style="width: 80px;">Bulan</th>
                    <th>Keterangan</th>
                    <th style="width: 112px;" class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_kas)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="color:#64748b;padding:14px;">
                            Tidak ada data pembayaran uang kas pada cakupan laporan ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_kas as $idx => $kas): ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td><?= e($kas['tanggal_bayar']) ?></td>
                            <td><?= e($kas['nim_anggota']) ?></td>
                            <td><?= e($kas['nama_anggota']) ?></td>
                            <td><?= e($kas['bulan_tagihan']) ?></td>
                            <td><?= e($kas['keterangan'] ?: '-') ?></td>
                            <td class="text-end"><?= e(format_rupiah((float)$kas['nominal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-end">SUBTOTAL UANG KAS (<?= (int)$summary['jumlah_kas'] ?> data)</td>
                    <td class="text-end"><?= e(format_rupiah($summary['total_kas'])) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- III. Rincian Transaksi Arus Kas -->
        <h3 class="section-heading">III. Rincian Transaksi Arus Kas (Masuk &amp; Keluar)</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 34px;" class="text-center">No</th>
                    <th style="width: 86px;">Tanggal</th>
                    <th style="width: 72px;" class="text-center">Jenis</th>
                    <th style="width: 130px;">Kategori</th>
                    <th>Deskripsi Transaksi</th>
                    <th style="width: 112px;" class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_transaksi)): ?>
                    <tr>
                        <td colspan="6" class="text-center" style="color:#64748b;padding:14px;">
                            Tidak ada data transaksi arus kas pada cakupan laporan ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_transaksi as $idx => $trx): ?>
                        <?php $is_masuk = ($trx['jenis'] === 'masuk'); ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td><?= e($trx['tanggal']) ?></td>
                            <td class="text-center">
                                <span class="badge-arus <?= $is_masuk ? 'badge-masuk' : 'badge-keluar' ?>">
                                    <?= $is_masuk ? 'Masuk' : 'Keluar' ?>
                                </span>
                            </td>
                            <td><?= e($trx['kategori']) ?></td>
                            <td><?= e($trx['deskripsi']) ?></td>
                            <td class="text-end"><?= e(format_rupiah((float)$trx['nominal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-end">SUBTOTAL UANG MASUK (<?= (int)$summary['jumlah_masuk'] ?> transaksi)</td>
                    <td class="text-end"><?= e(format_rupiah($summary['total_masuk'])) ?></td>
                </tr>
                <tr>
                    <td colspan="5" class="text-end">SUBTOTAL UANG KELUAR (<?= (int)$summary['jumlah_keluar'] ?> transaksi)</td>
                    <td class="text-end"><?= e(format_rupiah($summary['total_keluar'])) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Blok Pengesahan / Tanda Tangan Resmi -->
        <section class="signature-section" id="reportSignatureBlock" aria-label="Pengesahan Laporan">
            <div class="signature-date">Semarang, <?= e($tanggal_cetak_id) ?></div>
            <div class="signature-grid">
                <div>
                    <div>Mengetahui,</div>
                    <div><strong>Ketua Umum UKM UMC</strong></div>
                    <div class="signature-space"></div>
                    <div class="signature-name">
                        <?= $role === 'ketua' ? e($nama_pencetak) : '( ........................................ )' ?>
                    </div>
                    <div class="signature-role">Ketua Umum Unisbank Media Center</div>
                </div>
                <div>
                    <div>Dibuat oleh,</div>
                    <div><strong>Bendahara Umum UKM UMC</strong></div>
                    <div class="signature-space"></div>
                    <div class="signature-name">
                        <?= $role === 'bendahara' ? e($nama_pencetak) : '( ........................................ )' ?>
                    </div>
                    <div class="signature-role">Bendahara Umum Unisbank Media Center</div>
                </div>
            </div>
        </section>

        <footer class="report-footer-note">
            <span>Dokumen dihasilkan otomatis oleh Sistem Manajemen Keuangan UKM UMC</span>
            <span>Ref: <?= e($doc_number) ?></span>
        </footer>
    </article>
</main>

<script src="assets/js/print_report.js"></script>
</body>
</html>
