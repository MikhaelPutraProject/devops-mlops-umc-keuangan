<?php
// src/partials/budget_alerts.php
// Variabel yang diharapkan: $budget_monitoring, $role
$bm_items = $budget_monitoring['items'] ?? [];
$bm_summary = $budget_monitoring['summary'] ?? [
    'total_anggaran'   => 0.0,
    'total_realisasi'  => 0.0,
    'count_total'      => 0,
    'count_aman'       => 0,
    'count_peringatan' => 0,
    'count_melebihi'   => 0,
];
$bm_over = (int)$bm_summary['count_melebihi'];
$bm_warn = (int)$bm_summary['count_peringatan'];
$bm_visible_items = array_slice($bm_items, 0, 6);
?>
<div class="bento-card p-3 p-md-4 mb-4" id="budgetMonitoringSection">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-white">
                <i class="bi bi-speedometer2 text-warning me-2"></i>Monitoring Realisasi Anggaran
            </h6>
            <span class="badge bg-secondary bg-opacity-25 text-light rounded-pill">
                Pagu: <?= e(format_rupiah((float)$bm_summary['total_anggaran'])) ?>
            </span>
            <span class="badge bg-primary bg-opacity-25 text-info rounded-pill">
                Realisasi: <?= e(format_rupiah((float)$bm_summary['total_realisasi'])) ?>
            </span>
            <?php if ($bm_over > 0): ?>
                <span class="badge bg-danger bg-opacity-25 text-danger rounded-pill">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i><?= $bm_over ?> Melebihi Limit
                </span>
            <?php endif; ?>
            <?php if ($bm_warn > 0): ?>
                <span class="badge bg-warning bg-opacity-25 text-warning rounded-pill">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i><?= $bm_warn ?> Waspada
                </span>
            <?php endif; ?>
        </div>
        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAnggaran">
            <i class="bi bi-sliders2-vertical me-1"></i><?= $role === 'bendahara' ? 'Kelola Anggaran' : 'Lihat Semua Pagu' ?>
        </button>
    </div>

    <?php if ($bm_over > 0): ?>
        <div class="alert alert-danger border-danger border-opacity-50 bg-danger bg-opacity-10 text-danger rounded-4 py-2 px-3 small mb-3 d-flex align-items-center gap-2" id="budgetAlertBanner" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5 flex-shrink-0"></i>
            <div>
                <strong>Peringatan Over-Budget:</strong> Terdapat <strong><?= $bm_over ?></strong> kategori pengeluaran yang melebihi batas anggaran (&gt;100%). Segera lakukan evaluasi pengeluaran.
            </div>
        </div>
    <?php elseif ($bm_warn > 0): ?>
        <div class="alert alert-warning border-warning border-opacity-50 bg-warning bg-opacity-10 text-warning rounded-4 py-2 px-3 small mb-3 d-flex align-items-center gap-2" id="budgetAlertBanner" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
            <div>
                <strong>Peringatan Batas Anggaran:</strong> Terdapat <strong><?= $bm_warn ?></strong> kategori pengeluaran yang telah mencapai ≥80% dari pagu bulanan.
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($bm_visible_items)): ?>
        <div class="text-center text-secondary py-3 small rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
            <i class="bi bi-piggy-bank fs-4 d-block mb-1 opacity-50"></i>
            Belum ada pagu anggaran bulanan yang ditetapkan.
            <?php if ($role === 'bendahara'): ?>
                Klik <strong>Kelola Anggaran</strong> untuk menambahkan batas pengeluaran per kategori.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($bm_visible_items as $item): ?>
                <?php
                $is_over = ($item['level'] === 'melebihi');
                $border_cls = $is_over
                    ? 'border-danger border-opacity-50'
                    : ($item['level'] === 'peringatan' ? 'border-warning border-opacity-50' : 'border-secondary border-opacity-25');
                ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 rounded-4 bg-dark bg-opacity-50 border <?= $border_cls ?> h-100 budget-monitor-card"
                         data-budget-kategori="<?= e($item['kategori']) ?>"
                         data-budget-level="<?= e($item['level']) ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-white small"><?= e($item['kategori']) ?></div>
                                <div class="text-secondary" style="font-size:0.74rem;"><?= e($item['bulan']) ?> <?= (int)$item['tahun'] ?></div>
                            </div>
                            <span class="badge <?= e($item['badge_class']) ?> rounded-pill" style="font-size:0.7rem;">
                                <?= e($item['label']) ?>
                            </span>
                        </div>
                        <div class="progress bg-secondary bg-opacity-25 rounded-pill mb-2" style="height: 8px;" role="progressbar"
                             aria-valuenow="<?= (int)round((float)$item['bar_width']) ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar <?= e($item['bar_class']) ?> rounded-pill" style="width: <?= e((string)$item['bar_width']) ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-light fw-semibold"><?= e(format_rupiah((float)$item['realisasi'])) ?></span>
                            <span class="text-secondary">/ <?= e(format_rupiah((float)$item['batas_nominal'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:0.74rem;">
                            <span class="text-secondary"><?= number_format((float)$item['persen'], 1) ?>% terpakai</span>
                            <?php if ($is_over): ?>
                                <span class="text-danger fw-semibold">Over <?= e(format_rupiah(abs((float)$item['sisa']))) ?></span>
                            <?php else: ?>
                                <span class="text-success">Sisa <?= e(format_rupiah((float)$item['sisa'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($bm_items) > count($bm_visible_items)): ?>
            <div class="text-end mt-2">
                <button type="button" class="btn btn-link btn-sm text-warning text-decoration-none p-0" data-bs-toggle="modal" data-bs-target="#modalAnggaran">
                    Lihat semua <?= count($bm_items) ?> kategori anggaran &rarr;
                </button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
