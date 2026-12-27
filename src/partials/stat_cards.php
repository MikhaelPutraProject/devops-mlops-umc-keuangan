<?php
// src/partials/stat_cards.php
// Variabel yang diharapkan: $ringkasan, $daftar_kas
?>
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bento-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Total Uang Kas Anggota</span>
                <div class="icon-box bg-info bg-opacity-10 text-info"><i class="bi bi-people-fill"></i></div>
            </div>
            <h4 class="fw-bold mb-1 text-white"><?= format_rupiah($ringkasan['total_kas']) ?></h4>
            <span class="badge bg-info bg-opacity-10 text-info rounded-pill small"><?= count($daftar_kas) ?> Data Ditampilkan</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bento-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Total Uang Masuk Lain</span>
                <div class="icon-box bg-success bg-opacity-10 text-success"><i class="bi bi-arrow-down-left-circle-fill"></i></div>
            </div>
            <h4 class="fw-bold mb-1 text-success"><?= format_rupiah($ringkasan['total_masuk']) ?></h4>
            <span class="badge bg-success bg-opacity-10 text-success rounded-pill small">Dana Kampus / Sponsor</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bento-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-semibold">Total Uang Keluar</span>
                <div class="icon-box bg-danger bg-opacity-10 text-danger"><i class="bi bi-arrow-up-right-circle-fill"></i></div>
            </div>
            <h4 class="fw-bold mb-1 text-danger"><?= format_rupiah($ringkasan['total_keluar']) ?></h4>
            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill small">Operasional & Alat UMC</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="bento-hero p-4 h-100 text-white">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-white text-opacity-75 small fw-semibold">Saldo Akhir Aktif UMC</span>
                <div class="icon-box bg-white bg-opacity-25 text-white"><i class="bi bi-safe2-fill"></i></div>
            </div>
            <h3 class="fw-extrabold mb-1" style="font-weight:800;"><?= format_rupiah($ringkasan['saldo_akhir']) ?></h3>
            <span class="badge bg-black bg-opacity-25 text-white rounded-pill small">
                <i class="bi bi-shield-check text-warning me-1"></i>Terverifikasi Sistem
            </span>
        </div>
    </div>
</div>
