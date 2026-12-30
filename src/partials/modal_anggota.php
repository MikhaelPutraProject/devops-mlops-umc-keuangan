<?php
// src/partials/modal_anggota.php
// Variabel yang diharapkan: $role, $csrf_token, $daftar_anggota, $list_divisi
$total_anggota = count($daftar_anggota ?? []);
$jumlah_aktif = 0;
foreach (($daftar_anggota ?? []) as $ag) {
    if ((int)($ag['status_aktif'] ?? 0) === 1) {
        $jumlah_aktif++;
    }
}
?>
<!-- Modal Master Data Anggota UKM UMC (Bendahara: CRUD penuh, Ketua: Read-Only) -->
<div class="modal fade" id="modalAnggota" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content p-3">
            <div class="modal-header border-0 pb-2">
                <div>
                    <h5 class="modal-title fw-bold text-info mb-0">
                        <i class="bi bi-people-fill me-2"></i>Master Data Anggota UMC
                    </h5>
                    <p class="text-secondary small mb-0">
                        Daftar resmi anggota UKM UMC untuk memudahkan pencatatan uang kas tanpa typo NIM/nama.
                    </p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <?php if ($role === 'bendahara'): ?>
                <!-- Form Tambah / Edit Master Anggota -->
                <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-white small" id="anggotaFormTitle">
                            <i class="bi bi-person-plus-fill text-info me-1"></i>Tambah Anggota Baru
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-none" id="btnBatalEditAnggota">
                            Batal Edit
                        </button>
                    </div>
                    <form method="POST" action="index.php" id="formAnggota">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                        <input type="hidden" name="aksi" id="anggotaAksi" value="tambah_anggota">
                        <input type="hidden" name="id" id="anggotaId" value="">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggotaNim">NIM</label>
                                <input type="text" name="nim" id="anggotaNim" class="form-control form-control-sm" placeholder="23.01.53.xxxx" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggotaNama">Nama Lengkap</label>
                                <input type="text" name="nama" id="anggotaNama" class="form-control form-control-sm" placeholder="Nama lengkap anggota" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small text-secondary mb-1" for="anggotaDivisi">Divisi</label>
                                <select name="divisi" id="anggotaDivisi" class="form-select form-select-sm" required>
                                    <?php foreach (($list_divisi ?? []) as $div): ?>
                                        <option value="<?= e($div) ?>"><?= e($div) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-1">
                                <label class="form-label small text-secondary mb-1" for="anggotaStatus">Status</label>
                                <select name="status_aktif" id="anggotaStatus" class="form-select form-select-sm">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <button type="submit" class="btn btn-neon btn-sm w-100 py-2" id="btnSimpanAnggota">
                                    Simpan Anggota
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Filter & Ringkasan Jumlah -->
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-12 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary" style="border-radius:12px 0 0 12px;">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="anggotaSearchInput" class="form-control" style="border-radius:0 12px 12px 0;" placeholder="Cari NIM, nama anggota, atau divisi...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="anggotaStatusFilter" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 text-end">
                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-2 me-1">
                            <?= $jumlah_aktif ?> Aktif
                        </span>
                        <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-2 py-2" id="anggotaCountBadge">
                            <?= $total_anggota ?> Total
                        </span>
                    </div>
                </div>

                <!-- Tabel Master Anggota -->
                <div class="table-responsive" style="max-height: 360px;">
                    <table class="table table-custom table-hover align-middle mb-0 small" id="anggotaTable">
                        <thead>
                            <tr class="text-secondary">
                                <th>NIM</th>
                                <th>Nama Anggota</th>
                                <th>Divisi</th>
                                <th>Status</th>
                                <?php if ($role === 'bendahara'): ?>
                                    <th class="text-end">Opsi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_anggota)): ?>
                                <tr>
                                    <td colspan="<?= $role === 'bendahara' ? 5 : 4 ?>" class="text-center text-secondary py-5">
                                        Belum ada data anggota terdaftar.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_anggota as $ag): ?>
                                    <?php $is_aktif = (int)($ag['status_aktif'] ?? 0) === 1; ?>
                                    <tr class="anggota-row"
                                        data-status="<?= $is_aktif ? '1' : '0' ?>"
                                        data-search="<?= e(strtolower($ag['nim'] . ' ' . $ag['nama'] . ' ' . $ag['divisi'])) ?>">
                                        <td class="text-secondary fw-semibold" style="white-space:nowrap;"><?= e($ag['nim']) ?></td>
                                        <td class="text-white fw-semibold"><?= e($ag['nama']) ?></td>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-25 text-info rounded-pill px-2"><?= e($ag['divisi']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($is_aktif): ?>
                                                <span class="badge bg-success bg-opacity-25 text-success rounded-pill px-2">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill px-2">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($role === 'bendahara'): ?>
                                        <td class="text-end" style="white-space:nowrap;">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-warning border-0 js-edit-anggota-btn"
                                                    data-id="<?= (int)$ag['id'] ?>"
                                                    data-nim="<?= e($ag['nim']) ?>"
                                                    data-nama="<?= e($ag['nama']) ?>"
                                                    data-divisi="<?= e($ag['divisi']) ?>"
                                                    data-status="<?= $is_aktif ? '1' : '0' ?>"
                                                    title="Edit Anggota">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger border-0 js-hapus-btn"
                                                    data-tipe="anggota"
                                                    data-id="<?= (int)$ag['id'] ?>"
                                                    data-info="Anggota: <?= e($ag['nama']) ?> (<?= e($ag['nim']) ?>)"
                                                    title="Hapus Anggota">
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
