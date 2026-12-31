<?php
// src/partials/modals.php
// Variabel yang diharapkan: $role, $csrf_token, $list_bulan, $pesan_sukses, $pesan_error
?>
<!-- ========================================================================= -->
<!-- SEMUA MODAL POP-UP KUSTOM (TANPA ALERT / CONFIRM BAWAAN BROWSER SAMA SEKALI) -->
<!-- ========================================================================= -->

<!-- 1. Modal Pop-up Lihat Detail Lengkap -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-info" id="detKategoriHeader">Detail Data</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                    <div class="small text-secondary mb-1">Nama / Judul Utama</div>
                    <h5 class="fw-bold text-white mb-3" id="detJudul">-</h5>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="small text-secondary">Informasi</div>
                            <div class="fw-semibold text-light small" id="detSub">-</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-secondary">Tanggal Tercatat</div>
                            <div class="fw-semibold text-light small" id="detTanggal">-</div>
                        </div>
                    </div>

                    <div class="small text-secondary">Nominal Transaksi</div>
                    <h4 class="fw-extrabold text-gradient mb-3" id="detNominal">Rp 0</h4>

                    <div class="small text-secondary">Deskripsi / Keterangan Lengkap</div>
                    <div class="text-white small mt-1" id="detKet">-</div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-light rounded-pill px-4 w-100" data-bs-dismiss="modal">Tutup Detail</button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal Pop-up Konfirmasi Logout Kustom -->
<div class="modal fade" id="modalLogout" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content p-3 text-center">
            <div class="modal-body">
                <div class="icon-box bg-danger bg-opacity-10 text-danger mx-auto mb-3" style="width:56px;height:56px;font-size:1.6rem;">
                    <i class="bi bi-power"></i>
                </div>
                <h5 class="fw-bold text-white">Keluar dari Sistem?</h5>
                <p class="text-secondary small mb-4">Sesi keamanan Anda akan ditutup. Anda harus login kembali untuk masuk.</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill w-50" data-bs-dismiss="modal">Batal</button>
                    <a href="logout.php" class="btn btn-danger rounded-pill w-50 fw-semibold">Ya, Keluar</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2B. Modal Pop-up Ganti Password Mandiri (Bendahara & Ketua) -->
<div class="modal fade" id="modalGantiPassword" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold text-warning">
                    <i class="bi bi-shield-lock-fill me-2"></i>Ganti Password Akun
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary small mb-3">
                    Perbarui password untuk akun <strong class="text-white"><?= e($_SESSION['username'] ?? '') ?></strong>. Gunakan kombinasi yang kuat dan jangan gunakan password default.
                </p>
                <form method="POST" action="index.php" id="formGantiPassword" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <input type="hidden" name="aksi" value="ganti_password">

                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="pwdLama">Password Saat Ini</label>
                        <div class="input-group">
                            <input type="password" name="password_lama" id="pwdLama" class="form-control border-end-0" required placeholder="Masukkan password saat ini">
                            <button class="btn btn-outline-secondary border-start-0 border-secondary border-opacity-25 text-secondary js-toggle-password" type="button" data-target="pwdLama" aria-label="Tampilkan password saat ini">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="pwdBaru">Password Baru</label>
                        <div class="input-group">
                            <input type="password" name="password_baru" id="pwdBaru" class="form-control border-end-0" minlength="8" maxlength="72" required placeholder="Minimal 8 karakter kombinasi kuat">
                            <button class="btn btn-outline-secondary border-start-0 border-secondary border-opacity-25 text-secondary js-toggle-password" type="button" data-target="pwdBaru" aria-label="Tampilkan password baru">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2" id="pwdStrengthChecklist">
                            <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill" data-rule="len">8+ Karakter</span>
                            <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill" data-rule="upper">Huruf Besar</span>
                            <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill" data-rule="lower">Huruf Kecil</span>
                            <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill" data-rule="digit">Angka</span>
                            <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill" data-rule="symbol">Simbol</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small text-secondary" for="pwdKonfirmasi">Konfirmasi Password Baru</label>
                        <div class="input-group">
                            <input type="password" name="konfirmasi_password" id="pwdKonfirmasi" class="form-control border-end-0" minlength="8" maxlength="72" required placeholder="Ulangi password baru">
                            <button class="btn btn-outline-secondary border-start-0 border-secondary border-opacity-25 text-secondary js-toggle-password" type="button" data-target="pwdKonfirmasi" aria-label="Tampilkan konfirmasi password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="small mt-1 d-none" id="pwdMatchHint"></div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill w-50" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning rounded-pill w-50 fw-bold">Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 2C. Modal Pop-up Riwayat Audit Log Aktivitas (Read-Only, Transparansi Bendahara & Ketua) -->
<div class="modal fade" id="modalAuditLog" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content p-3">
            <div class="modal-header border-0 pb-2">
                <div>
                    <h5 class="modal-title fw-bold text-info mb-0">
                        <i class="bi bi-journal-check me-2"></i>Riwayat Audit Log Aktivitas
                    </h5>
                    <p class="text-secondary small mb-0">Rekam jejak otomatis 100 aktivitas terakhir (read-only) untuk transparansi &amp; audit UKM UMC.</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-12 col-md-7">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary" style="border-radius:12px 0 0 12px;">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="auditSearchInput" class="form-control" style="border-radius:0 12px 12px 0;" placeholder="Cari pengguna, aksi, detail, atau IP...">
                        </div>
                    </div>
                    <div class="col-8 col-md-3">
                        <select id="auditGroupFilter" class="form-select form-select-sm">
                            <option value="">Semua Kategori Aksi</option>
                            <option value="auth">Autentikasi &amp; Akun</option>
                            <option value="kas">Uang Kas Anggota</option>
                            <option value="transaksi">Arus Kas Umum</option>
                            <option value="anggota">Master Anggota</option>
                            <option value="anggaran">Anggaran Bulanan</option>
                            <option value="export">Export &amp; Backup</option>
                        </select>
                    </div>
                    <div class="col-4 col-md-2 text-end">
                        <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3 py-2" id="auditCountBadge">
                            <?= count($daftar_audit ?? []) ?> Log
                        </span>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 440px;">
                    <table class="table table-custom table-hover align-middle mb-0 small" id="auditLogTable">
                        <thead>
                            <tr class="text-secondary">
                                <th style="white-space:nowrap;">Waktu</th>
                                <th>Pengguna</th>
                                <th>Aksi</th>
                                <th>Detail Aktivitas</th>
                                <th class="text-end">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_audit)): ?>
                                <tr id="auditEmptyRow">
                                    <td colspan="5" class="text-center text-secondary py-5">
                                        Belum ada riwayat aktivitas tercatat.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_audit as $log): ?>
                                    <?php $meta = format_audit_badge($log['aksi']); ?>
                                    <tr class="audit-log-row"
                                        data-group="<?= e($meta['group']) ?>"
                                        data-aksi="<?= e($log['aksi']) ?>"
                                        data-search="<?= e(strtolower($log['username'] . ' ' . $log['role'] . ' ' . $log['aksi'] . ' ' . $meta['label'] . ' ' . $log['detail'] . ' ' . ($log['ip_address'] ?? ''))) ?>">
                                        <td class="text-secondary" style="white-space:nowrap; font-size:0.78rem;">
                                            <?= e($log['created_at']) ?>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="fw-semibold text-white"><?= e($log['username']) ?></span>
                                            <span class="badge bg-secondary bg-opacity-25 text-secondary text-uppercase ms-1" style="font-size:0.65rem;"><?= e($log['role']) ?></span>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="badge <?= e($meta['badge']) ?> rounded-pill px-2">
                                                <?= e($meta['label']) ?>
                                            </span>
                                        </td>
                                        <td class="text-light"><?= e($log['detail']) ?></td>
                                        <td class="text-end text-secondary" style="font-size:0.76rem; white-space:nowrap;">
                                            <?= e($log['ip_address'] ?? '-') ?>
                                        </td>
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

<?php require __DIR__ . '/modal_anggota.php'; ?>
<?php require __DIR__ . '/modal_anggaran.php'; ?>

<?php if ($role === 'bendahara'): ?>
<!-- 3. Modal Pop-up Tambah Data Baru (Tab Uang Kas & Arus Kas) -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill text-info me-2"></i>Tambah Data Keuangan UMC</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabTambahKas" type="button">
                            <i class="bi bi-people-fill me-1"></i> Uang Kas Anggota
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabTambahTrx" type="button">
                            <i class="bi bi-arrow-left-right me-1"></i> Arus Kas (Masuk / Keluar)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab Tambah Kas -->
                    <div class="tab-pane fade show active" id="tabTambahKas">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                            <input type="hidden" name="aksi" value="tambah_kas">
                            <div class="row g-3">
                                <?php if (!empty($daftar_anggota_aktif)): ?>
                                <div class="col-12">
                                    <label class="form-label small text-info fw-semibold" for="pilihAnggotaKas">
                                        <i class="bi bi-person-check-fill me-1"></i>Pilih Cepat dari Master Anggota Aktif (Opsional)
                                    </label>
                                    <select id="pilihAnggotaKas" class="form-select">
                                        <option value="">-- Pilih anggota untuk isi NIM &amp; Nama otomatis (atau ketik manual) --</option>
                                        <?php foreach ($daftar_anggota_aktif as $ag): ?>
                                            <option value="<?= (int)$ag['id'] ?>"
                                                    data-nim="<?= e($ag['nim']) ?>"
                                                    data-nama="<?= e($ag['nama']) ?>">
                                                <?= e($ag['nim']) ?> — <?= e($ag['nama']) ?> (<?= e($ag['divisi']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-5">
                                    <label class="form-label small text-secondary" for="kasNimInput">NIM Anggota</label>
                                    <input type="text" name="nim_anggota" id="kasNimInput" class="form-control" placeholder="23.01.53.xxxx" required>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small text-secondary" for="kasNamaInput">Nama Lengkap Anggota</label>
                                    <input type="text" name="nama_anggota" id="kasNamaInput" class="form-control" placeholder="Contoh: Mikhael Putra Wijaya" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Bulan Kas</label>
                                    <select name="bulan_tagihan" class="form-select" required>
                                        <?php foreach ($list_bulan as $b): ?>
                                            <option value="<?= e($b) ?>"><?= e($b) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary" for="kasNominalInput">Nominal (Rp)</label>
                                    <input type="number" id="kasNominalInput" name="nominal" class="form-control js-nominal-input" data-preview-target="kasNominalPreview" min="1000" step="500" placeholder="15000" required>
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-1">
                                        <span class="small text-info fw-semibold js-nominal-preview" id="kasNominalPreview">Format: Rp 0</span>
                                        <div class="d-flex gap-1" role="group" aria-label="Nominal cepat kas">
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="kasNominalInput" data-nominal="10000" style="font-size:0.72rem;">10k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="kasNominalInput" data-nominal="15000" style="font-size:0.72rem;">15k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="kasNominalInput" data-nominal="20000" style="font-size:0.72rem;">20k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="kasNominalInput" data-nominal="25000" style="font-size:0.72rem;">25k</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-secondary">Tanggal Bayar</label>
                                    <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Keterangan Pembayaran</label>
                                    <input type="text" name="keterangan" class="form-control" placeholder="Lunas via QRIS / Transfer BCA / Tunai">
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-neon w-100">Simpan Data Uang Kas</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Tab Tambah Transaksi -->
                    <div class="tab-pane fade" id="tabTambahTrx">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                            <input type="hidden" name="aksi" value="tambah_transaksi">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label small text-secondary">Jenis Arus Kas</label>
                                    <select name="jenis" class="form-select" required>
                                        <option value="masuk">🟢 Uang Masuk (+)</option>
                                        <option value="keluar">🔴 Uang Keluar (-)</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small text-secondary">Kategori Transaksi</label>
                                    <input type="text" name="kategori" class="form-control" placeholder="Dana Kemahasiswaan / Sewa Kamera / Konsumsi" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small text-secondary" for="trxNominalInput">Nominal (Rp)</label>
                                    <input type="number" id="trxNominalInput" name="nominal" class="form-control js-nominal-input" data-preview-target="trxNominalPreview" min="1000" step="500" placeholder="100000" required>
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-1">
                                        <span class="small text-info fw-semibold js-nominal-preview" id="trxNominalPreview">Format: Rp 0</span>
                                        <div class="d-flex gap-1" role="group" aria-label="Nominal cepat transaksi">
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="trxNominalInput" data-nominal="25000" style="font-size:0.72rem;">25k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="trxNominalInput" data-nominal="50000" style="font-size:0.72rem;">50k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="trxNominalInput" data-nominal="100000" style="font-size:0.72rem;">100k</button>
                                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="trxNominalInput" data-nominal="250000" style="font-size:0.72rem;">250k</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small text-secondary">Tanggal Transaksi</label>
                                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Deskripsi Lengkap</label>
                                    <input type="text" name="deskripsi" class="form-control" placeholder="Rincian keperluan dana masuk atau keluar..." required>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-neon w-100">Simpan Arus Kas UMC</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. Modal Pop-up Edit Uang Kas Anggota -->
<div class="modal fade" id="modalEditKas" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-pencil-square me-2"></i>Edit Data Uang Kas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <input type="hidden" name="aksi" value="edit_kas">
                    <input type="hidden" name="id" id="editKasId">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small text-secondary">NIM Anggota</label>
                            <input type="text" name="nim_anggota" id="editKasNim" class="form-control" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small text-secondary">Nama Anggota</label>
                            <input type="text" name="nama_anggota" id="editKasNama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Bulan Kas</label>
                            <select name="bulan_tagihan" id="editKasBulan" class="form-select" required>
                                <?php foreach ($list_bulan as $b): ?>
                                    <option value="<?= e($b) ?>"><?= e($b) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary" for="editKasNominal">Nominal (Rp)</label>
                            <input type="number" name="nominal" id="editKasNominal" class="form-control js-nominal-input" data-preview-target="editKasNominalPreview" min="1000" required>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-1">
                                <span class="small text-warning fw-semibold js-nominal-preview" id="editKasNominalPreview">Format: Rp 0</span>
                                <div class="d-flex gap-1" role="group" aria-label="Nominal cepat edit kas">
                                    <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="editKasNominal" data-nominal="10000" style="font-size:0.72rem;">10k</button>
                                    <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="editKasNominal" data-nominal="15000" style="font-size:0.72rem;">15k</button>
                                    <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 rounded-pill js-nominal-preset" data-target="editKasNominal" data-nominal="20000" style="font-size:0.72rem;">20k</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Tanggal Bayar</label>
                            <input type="date" name="tanggal_bayar" id="editKasTanggal" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Keterangan</label>
                            <input type="text" name="keterangan" id="editKasKet" class="form-control">
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-warning w-100 fw-bold rounded-3">Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 5. Modal Pop-up Edit Transaksi Arus Kas -->
<div class="modal fade" id="modalEditTrx" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-pencil-square me-2"></i>Edit Transaksi Arus Kas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <input type="hidden" name="aksi" value="edit_transaksi">
                    <input type="hidden" name="id" id="editTrxId">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small text-secondary">Jenis Arus</label>
                            <select name="jenis" id="editTrxJenis" class="form-select" required>
                                <option value="masuk">🟢 Uang Masuk (+)</option>
                                <option value="keluar">🔴 Uang Keluar (-)</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small text-secondary">Kategori</label>
                            <input type="text" name="kategori" id="editTrxKategori" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary" for="editTrxNominal">Nominal (Rp)</label>
                            <input type="number" name="nominal" id="editTrxNominal" class="form-control js-nominal-input" data-preview-target="editTrxNominalPreview" min="1000" required>
                            <div class="small text-warning fw-semibold mt-1 js-nominal-preview" id="editTrxNominalPreview">Format: Rp 0</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Tanggal</label>
                            <input type="date" name="tanggal" id="editTrxTanggal" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Deskripsi Lengkap</label>
                            <input type="text" name="deskripsi" id="editTrxDeskripsi" class="form-control" required>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-warning w-100 fw-bold rounded-3">Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 6. Modal Pop-up Konfirmasi Hapus Kustom (Pengganti confirm() Browser) -->
<div class="modal fade" id="modalHapus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content p-3 text-center">
            <div class="modal-body">
                <div class="icon-box bg-danger bg-opacity-10 text-danger mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;">
                    <i class="bi bi-trash3-fill"></i>
                </div>
                <h5 class="fw-bold text-white">Hapus Data Ini?</h5>
                <p class="text-secondary small mb-2" id="hapusInfoText">-</p>
                <p class="text-danger small mb-4">Tindakan ini tidak dapat dibatalkan.</p>
                <form method="POST" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <input type="hidden" name="aksi" id="hapusAksi" value="hapus_data">
                    <input type="hidden" name="tipe" id="hapusTipe">
                    <input type="hidden" name="id" id="hapusId">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill w-50" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill w-50 fw-bold">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 7. Pop-up Notifikasi Kustom Web (Sukses / Error) -->
<?php if ($pesan_sukses !== '' || $pesan_error !== ''): ?>
<div class="custom-toast-backdrop" id="customWebToast">
    <div class="bento-card p-3 border <?= $pesan_sukses !== '' ? 'border-success' : 'border-danger' ?> shadow-lg d-flex align-items-center gap-3">
        <div class="icon-box <?= $pesan_sukses !== '' ? 'bg-success text-white' : 'bg-danger text-white' ?>">
            <i class="bi <?= $pesan_sukses !== '' ? 'bi-check2-all' : 'bi-shield-exclamation' ?>"></i>
        </div>
        <div class="flex-grow-1">
            <div class="fw-bold small <?= $pesan_sukses !== '' ? 'text-success' : 'text-danger' ?>">
                <?= $pesan_sukses !== '' ? 'Berhasil!' : 'Peringatan Keamanan' ?>
            </div>
            <div class="text-white small"><?= e($pesan_sukses ?: $pesan_error) ?></div>
        </div>
        <button type="button" class="btn-close btn-close-white js-close-toast" aria-label="Tutup notifikasi"></button>
    </div>
</div>
<?php endif; ?>
