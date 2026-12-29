<?php
// src/partials/rekap_kas.php
// Variabel yang diharapkan: $rekap_kas, $filter_bulan, $keyword, $filter_jenis, $limit_view
$anggota_aktif = (int)($rekap_kas['total_anggota_aktif'] ?? 0);
$anggota_unik = (int)($rekap_kas['total_anggota_unik'] ?? 0);
$denominator_basis = $anggota_aktif > 0 ? $anggota_aktif : $anggota_unik;
$total_unik = max(1, $denominator_basis);
$has_any_member = $denominator_basis > 0;
?>
<div class="bento-card p-3 p-md-4 mb-4" id="rekapKasBulanan">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-white">
                <i class="bi bi-calendar2-check-fill text-info me-2"></i>Rekap Status Kas Bulanan
            </h6>
            <span class="badge bg-info bg-opacity-10 text-info rounded-pill">
                <?= $anggota_aktif > 0 ? "{$anggota_aktif} Anggota Aktif" : "{$anggota_unik} Anggota Unik" ?>
            </span>
            <span class="badge bg-success bg-opacity-10 text-success rounded-pill">
                <?= (int)($rekap_kas['bulan_aktif'] ?? 0) ?>/12 Bulan Aktif
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-secondary small d-none d-sm-inline">Klik bulan untuk memfilter tabel kas</span>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#rekapKasGrid" aria-expanded="true">
                <i class="bi bi-chevron-expand me-1"></i>Ringkas
            </button>
        </div>
    </div>

    <div class="collapse show" id="rekapKasGrid">
        <div class="row g-2">
            <?php foreach (($rekap_kas['per_bulan'] ?? []) as $item): ?>
                <?php
                $is_active = ($filter_bulan === $item['bulan']);
                $count = (int)$item['jumlah_anggota'];
                $pct = $has_any_member ? min(100, (int)round(($count / $total_unik) * 100)) : 0;

                $query = [];
                if ($keyword !== '') $query['q'] = $keyword;
                if (!$is_active) $query['bulan'] = $item['bulan'];
                if ($filter_jenis !== '') $query['jenis'] = $filter_jenis;
                if (($tanggal_dari ?? '') !== '') $query['dari'] = $tanggal_dari;
                if (($tanggal_sampai ?? '') !== '') $query['sampai'] = $tanggal_sampai;
                if (($sort ?? 'terbaru') !== 'terbaru') $query['sort'] = $sort;
                if ($limit_view === 'all') $query['limit'] = 'all';
                $href = 'index.php' . (!empty($query) ? '?' . http_build_query($query) : '');
                ?>
                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                    <a href="<?= e($href) ?>"
                       class="month-tile d-block text-decoration-none p-2 px-3 h-100 <?= $is_active ? 'month-tile-active' : '' ?>"
                       data-rekap-bulan="<?= e($item['bulan']) ?>"
                       data-rekap-count="<?= $count ?>"
                       title="<?= $is_active ? 'Klik untuk menghapus filter bulan ' . e($item['bulan']) : 'Filter uang kas bulan ' . e($item['bulan']) ?>">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold small <?= $is_active ? 'text-white' : 'text-light' ?>">
                                <?= e($item['bulan']) ?>
                            </span>
                            <span class="badge rounded-pill <?= $count > 0 ? 'bg-info bg-opacity-25 text-info' : 'bg-secondary bg-opacity-25 text-secondary' ?>" style="font-size:0.68rem;">
                                <?= $count ?> lunas
                            </span>
                        </div>
                        <div class="fw-bold <?= $count > 0 ? 'text-white' : 'text-secondary' ?>" style="font-size:0.82rem;">
                            <?= format_rupiah((float)$item['total_nominal']) ?>
                        </div>
                        <div class="progress mt-2" style="height: 4px; background: rgba(255,255,255,0.08);">
                            <div class="progress-bar <?= $is_active ? 'bg-warning' : 'bg-info' ?>" role="progressbar" style="width: <?= $pct ?>%;" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
