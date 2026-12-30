<?php
// src/partials/navbar.php
// Variabel yang diharapkan: $role, $csrf_token
?>
<nav class="navbar navbar-expand-lg navbar-glass sticky-top py-2 py-lg-3" aria-label="Navigasi Utama UMC Finance">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 text-white d-flex align-items-center gap-2" href="index.php">
            <span class="icon-box bg-primary bg-opacity-25 text-info" style="width:38px;height:38px;font-size:1.1rem;" aria-hidden="true">
                <i class="bi bi-wallet2"></i>
            </span>
            <span>UMC <span class="text-gradient">Finance.</span></span>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <span class="pill-role text-uppercase">
                <i class="bi bi-stars me-1" aria-hidden="true"></i><?= e($role) ?>
            </span>
            <button class="navbar-toggler border-secondary border-opacity-25 rounded-3 px-2 py-1 text-white"
                type="button"
                id="btnNavbarToggler"
                data-bs-toggle="collapse"
                data-bs-target="#umcMainNavbar"
                aria-controls="umcMainNavbar"
                aria-expanded="false"
                aria-label="Buka menu navigasi">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
        </div>

        <div class="collapse navbar-collapse justify-content-lg-end mt-3 mt-lg-0" id="umcMainNavbar">
            <div class="d-flex flex-wrap align-items-center gap-2 navbar-actions">
                <span class="d-none d-xl-inline text-secondary small me-1">
                    Halo, <strong class="text-white"><?= e($_SESSION['nama_lengkap']) ?></strong>
                </span>
                <span class="d-none d-lg-inline-flex pill-role text-uppercase me-1">
                    <i class="bi bi-stars me-1" aria-hidden="true"></i><?= e($role) ?>
                </span>

                <?php
                $export_filtered_url = build_query_url(
                    $current_filters ?? [],
                    ['export' => 'excel', 'scope' => 'filtered'],
                    ['page_kas', 'page_trx', 'limit']
                );
                $print_query = build_query_url(
                    $current_filters ?? [],
                    ['scope' => !empty($has_active_filter) ? 'filtered' : 'all'],
                    ['page_kas', 'page_trx', 'limit']
                );
                $print_report_url = preg_replace('/^index\.php/', 'laporan_cetak.php', $print_query);
                ?>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-success rounded-pill px-3 dropdown-toggle" type="button" id="dropdownExportExcel" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu export Excel dan CSV">
                        <i class="bi bi-file-earmark-spreadsheet-fill me-1" aria-hidden="true"></i> Export Excel
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end border border-secondary border-opacity-25 rounded-4 shadow-lg p-2" aria-labelledby="dropdownExportExcel">
                        <li>
                            <a class="dropdown-item rounded-3 py-2 small d-flex align-items-center justify-content-between gap-2" href="<?= e($export_filtered_url) ?>">
                                <span><i class="bi bi-funnel-fill text-info me-2" aria-hidden="true"></i>Export Data Terfilter</span>
                                <?php if (!empty($has_active_filter)): ?>
                                    <span class="badge bg-info bg-opacity-25 text-info rounded-pill">Aktif</span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2 small" href="index.php?export=excel&amp;scope=all">
                                <i class="bi bi-table text-success me-2" aria-hidden="true"></i>Export Semua Keuangan
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2 small" href="index.php?export=anggota">
                                <i class="bi bi-people-fill text-primary me-2" aria-hidden="true"></i>Export Master Anggota
                            </a>
                        </li>
                    </ul>
                </div>

                <a href="<?= e($print_report_url) ?>" id="btnNavPrintReport" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill px-3" title="Buka versi cetak resmi A4 / Simpan PDF" aria-label="Cetak laporan resmi atau simpan PDF">
                    <i class="bi bi-printer-fill me-1" aria-hidden="true"></i> Cetak PDF
                </a>

                <?php if ($role === 'bendahara'): ?>
                    <form method="POST" action="index.php" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                        <input type="hidden" name="aksi" value="backup_sql">
                        <button type="submit" class="btn btn-sm btn-outline-info rounded-pill px-3" aria-label="Unduh backup database SQL">
                            <i class="bi bi-database-down me-1" aria-hidden="true"></i> Backup DB
                        </button>
                    </form>
                <?php endif; ?>

                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAnggota" aria-label="Buka Master Data Anggota">
                    <i class="bi bi-people-fill me-1" aria-hidden="true"></i> Anggota
                </button>

                <?php
                $budget_alert_count = (int)($budget_monitoring['summary']['count_melebihi'] ?? 0)
                    + (int)($budget_monitoring['summary']['count_peringatan'] ?? 0);
                ?>
                <button type="button" id="btnNavAnggaran" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAnggaran" aria-label="Buka Anggaran Bulanan">
                    <i class="bi bi-sliders2-vertical me-1" aria-hidden="true"></i> Anggaran
                    <?php if ($budget_alert_count > 0): ?>
                        <span class="badge bg-danger text-white rounded-pill ms-1"><?= $budget_alert_count ?></span>
                    <?php endif; ?>
                </button>

                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAuditLog" aria-label="Buka Audit Log Aktivitas">
                    <i class="bi bi-journal-text me-1" aria-hidden="true"></i> Audit Log
                </button>

                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalGantiPassword" aria-label="Ganti password akun">
                    <i class="bi bi-key-fill me-1" aria-hidden="true"></i> Ganti Password
                </button>

                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalLogout" aria-label="Keluar dari akun">
                    <i class="bi bi-power me-1" aria-hidden="true"></i> Keluar
                </button>
            </div>
        </div>
    </div>
</nav>
