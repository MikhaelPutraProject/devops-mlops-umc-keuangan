<?php
// src/partials/charts.php
// Variabel yang diharapkan: $chart_analytics
$chart_json = json_encode(
    $chart_analytics ?? [],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$period_label = (string)($chart_analytics['period_label'] ?? 'Seluruh Periode');
$has_chart_data = !empty($chart_analytics['has_data']);
?>
<div class="bento-card p-3 p-md-4 mb-4" id="analyticsChartsSection">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-white">
                <i class="bi bi-graph-up-arrow text-info me-2"></i>Analitik Visual Keuangan UMC
            </h6>
            <span class="badge bg-primary bg-opacity-25 text-info rounded-pill">
                <?= e($period_label) ?>
            </span>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih tipe grafik arus kas">
            <button type="button" class="btn btn-outline-info active js-chart-type-btn" data-chart-type="bar">
                <i class="bi bi-bar-chart-fill me-1"></i>Bar
            </button>
            <button type="button" class="btn btn-outline-info js-chart-type-btn" data-chart-type="line">
                <i class="bi bi-activity me-1"></i>Line
            </button>
        </div>
    </div>

    <div class="row g-3" id="analyticsChartsBody">
        <div class="col-12" id="cashflowChartCol">
            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-light">Tren Arus Kas Bulanan (Kas Anggota, Masuk &amp; Keluar)</span>
                    <span class="text-secondary" style="font-size: 0.74rem;">Satuan: Rupiah (IDR)</span>
                </div>
                <?php if (!$has_chart_data): ?>
                    <div class="text-center text-secondary py-5 small">
                        <i class="bi bi-bar-chart-line fs-2 d-block mb-2 opacity-50"></i>
                        Belum ada data keuangan pada periode ini untuk ditampilkan pada grafik.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 280px;">
                        <canvas id="cashflowMonthlyChart" aria-label="Grafik Arus Kas Bulanan"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script type="application/json" id="umcChartData"><?= $chart_json !== false ? $chart_json : '{}' ?></script>
</div>
