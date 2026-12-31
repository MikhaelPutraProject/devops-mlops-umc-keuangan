<?php
// src/partials/smart_insights.php
// Variabel yang diharapkan: $smart_insights
$fc = $smart_insights['forecast'] ?? [
    'active_months'          => 0,
    'projected_inflow'       => 0.0,
    'projected_outflow'      => 0.0,
    'projected_net'          => 0.0,
    'projected_next_balance' => 0.0,
    'burn_rate'              => 0.0,
    'runway_months'          => null,
    'trend'                  => 'stabil',
    'trend_label'            => 'Belum Ada Tren',
];
$anomalies = $smart_insights['anomalies'] ?? [];
$anomaly_count = count($anomalies);
$top_anomalies = array_slice($anomalies, 0, 5);

$trend_badge = match ($fc['trend'] ?? 'stabil') {
    'surplus' => 'bg-success bg-opacity-25 text-success',
    'defisit' => 'bg-danger bg-opacity-25 text-danger',
    default   => 'bg-secondary bg-opacity-25 text-light',
};
$net_prefix = ((float)$fc['projected_net'] >= 0) ? '+' : '';
$runway_text = ($fc['runway_months'] === null)
    ? 'Stabil (tanpa burn)'
    : number_format((float)$fc['runway_months'], 1) . ' bulan';
?>
<div class="bento-card p-3 p-md-4 mb-4" id="smartInsightSection">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-white">
                <i class="bi bi-cpu-fill text-info me-2" aria-hidden="true"></i>Smart Finance Insight (Proyeksi &amp; Deteksi Anomali)
            </h6>
            <span class="badge <?= e($trend_badge) ?> rounded-pill">
                <?= e((string)$fc['trend_label']) ?>
            </span>
            <span class="badge bg-primary bg-opacity-25 text-info rounded-pill">
                Basis: <?= (int)$fc['active_months'] ?> bulan aktif
            </span>
        </div>
        <span class="text-secondary" style="font-size:0.75rem;">
            Weighted Moving Average &amp; Deteksi Outlier Statistik
        </span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 h-100">
                <div class="text-secondary small mb-1">Proyeksi Saldo Bulan Depan</div>
                <div class="fs-5 fw-bold text-white" id="insightProjectedBalance">
                    <?= e(format_rupiah((float)$fc['projected_next_balance'])) ?>
                </div>
                <div class="small mt-1 <?= ((float)$fc['projected_net'] >= 0) ? 'text-success' : 'text-danger' ?>">
                    Est. Arus Bersih: <?= $net_prefix ?><?= e(format_rupiah((float)$fc['projected_net'])) ?>/bln
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 h-100">
                <div class="text-secondary small mb-1">Est. Pemasukan Bulanan</div>
                <div class="fs-5 fw-bold text-success">
                    <?= e(format_rupiah((float)$fc['projected_inflow'])) ?>
                </div>
                <div class="text-secondary small mt-1">
                    Rata-rata tertimbang Kas + Masuk
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 h-100">
                <div class="text-secondary small mb-1">Estimasi Runway &amp; Burn Rate</div>
                <div class="fs-5 fw-bold text-info" id="insightRunway">
                    <?= e($runway_text) ?>
                </div>
                <div class="text-secondary small mt-1">
                    Burn Rate: <?= e(format_rupiah((float)$fc['burn_rate'])) ?>/bln
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border <?= $anomaly_count > 0 ? 'border-warning border-opacity-50' : 'border-secondary border-opacity-25' ?> h-100">
                <div class="text-secondary small mb-1">Anomali Pengeluaran</div>
                <div class="fs-5 fw-bold <?= $anomaly_count > 0 ? 'text-warning' : 'text-success' ?>" id="insightAnomalyCount">
                    <?= $anomaly_count > 0 ? ($anomaly_count . ' Perlu Review') : '0 Anomali' ?>
                </div>
                <div class="text-secondary small mt-1">
                    <?= $anomaly_count > 0 ? 'Pengeluaran jauh di atas pola normal' : 'Semua pengeluaran dalam batas wajar' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($anomaly_count > 0): ?>
        <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning border-opacity-25" id="insightAnomalyList">
            <div class="small fw-bold text-warning mb-2">
                <i class="bi bi-exclamation-diamond-fill me-1" aria-hidden="true"></i>
                Transaksi Pengeluaran Terdeteksi Anomali (Perlu Review):
            </div>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($top_anomalies as $anom): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25 small">
                        <div>
                            <span class="fw-semibold text-white"><?= e($anom['kategori']) ?></span>
                            <span class="text-secondary ms-1">(<?= e($anom['tanggal']) ?>)</span>
                            <?php if ($anom['deskripsi'] !== ''): ?>
                                <div class="text-secondary" style="font-size:0.75rem;"><?= e($anom['deskripsi']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning bg-opacity-25 text-warning rounded-pill">
                                <?= e($anom['reason']) ?>
                            </span>
                            <span class="fw-bold text-danger"><?= e(format_rupiah((float)$anom['nominal'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="p-2 px-3 rounded-4 bg-success bg-opacity-10 border border-success border-opacity-25 text-success small d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>Tidak ada transaksi pengeluaran anomali yang terdeteksi saat ini.</span>
        </div>
    <?php endif; ?>
</div>
