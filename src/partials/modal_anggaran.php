<?php
// src/partials/modal_anggaran.php
// Variabel yang diharapkan: $role, $csrf_token, $list_bulan, $budget_monitoring
$anggaran_items = $budget_monitoring['items'] ?? [];
$anggaran_summary = $budget_monitoring['summary'] ?? [
    'count_total'      => 0,
    'count_aman'       => 0,
    'count_peringatan' => 0,
    'count_melebihi'   => 0,
];
$tahun_default = (int)date('Y');
?>
<!-- Modal Kelola Anggaran Bulanan UKM UMC (Bendahara: CRUD penuh, Ketua: Read-Only) -->
<div class="modal fade" id="modalAnggaran" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content p-3">
            <div class="modal-header border-0 pb-2">
                <div>
                    <h5 class="modal-title fw-bold text-warning mb-0">
                        <i class="bi bi-sliders2-vertical me-2"></i>Anggaran Bulanan &amp; Batas Pengeluaran
                    </h5>
                    <p class="text-secondary small mb-0">
                        Tetapkan pagu batas per kategori pengeluaran agar dashboard otomatis memberi peringatan saat mencapai ≥80% atau melebihi 100%.
                    </p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <?php if ($role === 'bendahara'): ?>
                <!-- Form Tambah / Edit Anggaran -->
                <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-white small" id="anggaranFormTitle">
                            <i class="bi bi-plus-circle-fill text-warning me-1"></i>Tambah Batas Anggaran Baru
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-none" id="btnBatalEditAnggaran">
                            Batal Edit
                        </button>
                    </div>
                    <form method="POST" action="index.php" id="formAnggaran">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                        <input type="hidden" name="aksi" id="anggaranAksi" value="tambah_anggaran">
                        <input type="hidden" name="id" id="anggaranId" value="">
                        <div class="row g-2 align-items-start">
                            <div class="col-12 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggaranKategori">Kategori Pengeluaran</label>
                                <input type="text" name="kategori" id="anggaranKategori" class="form-control form-control-sm" placeholder="Konsumsi / Peralatan / Sewa" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small text-secondary mb-1" for="anggaranBulan">Bulan</label>
                                <select name="bulan" id="anggaranBulan" class="form-select form-select-sm" required>
                                    <?php foreach (($list_bulan ?? []) as $b): ?>
                                        <option value="<?= e($b) ?>"><?= e($b) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-1">
                                <label class="form-label small text-secondary mb-1" for="anggaranTahun">Tahun</label>
                                <input type="number" name="tahun" id="anggaranTahun" class="form-control form-control-sm" min="2020" max="2100" value="<?= $tahun_default ?>" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggaranBatas">Batas Pagu (Rp)</label>
                                <input type="number" name="batas_nominal" id="anggaranBatas" class="form-control form-control-sm js-nominal-input" data-preview-target="anggaranBatasPreview" min="1000" step="1000" placeholder="250000" required>
                                <div class="small text-warning fw-semibold mt-1 js-nominal-preview" id="anggaranBatasPreview" style="font-size:0.74rem;">Format: Rp 0</div>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggaranCatatan">Catatan (Opsional)</label>
                                <div class="d-flex gap-2">
                                    <input type="text" name="catatan" id="anggaranCatatan" class="form-control form-control-sm" placeholder="Proker / operasional">
                                    <button type="submit" class="btn btn-neon btn-sm px-3 flex-shrink-0" id="btnSimpanAnggaran">
                                        Simpan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Filter & Ringkasan Status -->
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary" style="border-radius:12px 0 0 12px;">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="anggaranSearchInput" class="form-control" style="border-radius:0 12px 12px 0;" placeholder="Cari kategori, bulan, tahun, atau catatan...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="anggaranLevelFilter" class="form-select form-select-sm">
                            <option value="">Semua Status Limit</option>
                            <option value="melebihi">Melebihi Limit (&gt;100%)</option>
                            <option value="peringatan">Waspada (≥80%)</option>
                            <option value="aman">Aman (&lt;80%)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 text-end">
                        <span class="badge bg-danger bg-opacity-25 text-danger rounded-pill px-2 py-2 me-1">
                            <?= (int)$anggaran_summary['count_melebihi'] ?> Over
                        </span>
                        <span class="badge bg-warning bg-opacity-25 text-warning rounded-pill px-2 py-2 me-1">
                            <?= (int)$anggaran_summary['count_peringatan'] ?> Waspada
                        </span>
                        <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-2 py-2" id="anggaranCountBadge">
                            <?= (int)$anggaran_summary['count_total'] ?> Pagu
                        </span>
                    </div>
                </div>

                <!-- Tabel Daftar Anggaran -->
                <div class="table-responsive" style="max-height: 360px;">
                    <table class="table table-custom table-hover align-middle mb-0 small" id="anggaranTable">
                        <thead>
                            <tr class="text-secondary">
                                <th>Kategori &amp; Catatan</th>
                                <th>Periode</th>
                                <th class="text-end">Pagu Limit</th>
                                <th class="text-end">Realisasi</th>
                                <th>Status</th>
                                <?php if ($role === 'bendahara'): ?>
                                    <th class="text-end">Opsi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($anggaran_items)): ?>
                                <tr>
                                    <td colspan="<?= $role === 'bendahara' ? 6 : 5 ?>" class="text-center text-secondary py-5">
                                        Belum ada batas anggaran bulanan yang ditetapkan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($anggaran_items as $item): ?>
                                    <tr class="anggaran-row"
                                        data-level="<?= e($item['level']) ?>"
                                        data-search="<?= e(strtolower($item['kategori'] . ' ' . $item['bulan'] . ' ' . $item['tahun'] . ' ' . $item['catatan'])) ?>">
                                        <td>
                                            <div class="fw-semibold text-white"><?= e($item['kategori']) ?></div>
                                            <div class="text-secondary" style="font-size:0.74rem;"><?= e($item['catatan']) ?></div>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="badge bg-primary bg-opacity-25 text-info rounded-pill px-2">
                                                <?= e($item['bulan']) ?> <?= (int)$item['tahun'] ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-light fw-semibold" style="white-space:nowrap;">
                                            <?= e(format_rupiah((float)$item['batas_nominal'])) ?>
                                        </td>
                                        <td class="text-end" style="white-space:nowrap;">
                                            <div class="fw-semibold text-white"><?= e(format_rupiah((float)$item['realisasi'])) ?></div>
                                            <div class="text-secondary" style="font-size:0.72rem;"><?= number_format((float)$item['persen'], 1) ?>%</div>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="badge <?= e($item['badge_class']) ?> rounded-pill px-2" data-budget-level="<?= e($item['level']) ?>">
                                                <?= e($item['label']) ?>
                                            </span>
                                        </td>
                                        <?php if ($role === 'bendahara'): ?>
                                        <td class="text-end" style="white-space:nowrap;">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-warning border-0 js-edit-anggaran-btn"
                                                    data-id="<?= (int)$item['id'] ?>"
                                                    data-kategori="<?= e($item['kategori']) ?>"
                                                    data-bulan="<?= e($item['bulan']) ?>"
                                                    data-tahun="<?= (int)$item['tahun'] ?>"
                                                    data-batas="<?= e((string)$item['batas_nominal']) ?>"
                                                    data-catatan="<?= e($item['catatan']) ?>"
                                                    title="Edit Anggaran">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger border-0 js-hapus-btn"
                                                    data-tipe="anggaran"
                                                    data-id="<?= (int)$item['id'] ?>"
                                                    data-info="Anggaran: <?= e($item['kategori']) ?> (<?= e($item['bulan']) ?> <?= (int)$item['tahun'] ?>)"
                                                    title="Hapus Anggaran">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 pt-2">
                <button type="button" class="btn btn-outline-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
