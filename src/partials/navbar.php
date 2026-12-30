<?php
// src/partials/navbar.php
// Variabel yang diharapkan: $role, $csrf_token
?>
<nav class="navbar navbar-expand-lg navbar-glass sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 text-white d-flex align-items-center gap-2" href="index.php">
            <span class="icon-box bg-primary bg-opacity-25 text-info" style="width:38px;height:38px;font-size:1.1rem;">
                <i class="bi bi-wallet2"></i>
            </span>
            <span>UMC <span class="text-gradient">Finance.</span></span>
        </a>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="d-none d-md-inline text-secondary small me-1">
                Halo, <strong class="text-white"><?= e($_SESSION['nama_lengkap']) ?></strong>
            </span>
            <span class="pill-role text-uppercase me-2">
                <i class="bi bi-stars me-1"></i><?= e($role) ?>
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
                <button class="btn btn-sm btn-outline-success rounded-pill px-3 dropdown-toggle" type="button" id="dropdownExportExcel" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Export Excel
                </button>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end border border-secondary border-opacity-25 rounded-4 shadow-lg p-2" aria-labelledby="dropdownExportExcel">
                    <li>
                        <a class="dropdown-item rounded-3 py-2 small d-flex align-items-center justify-content-between gap-2" href="<?= e($export_filtered_url) ?>">
                            <span><i class="bi bi-funnel-fill text-info me-2"></i>Export Data Terfilter</span>
                            <?php if (!empty($has_active_filter)): ?>
                                <span class="badge bg-info bg-opacity-25 text-info rounded-pill">Aktif</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item rounded-3 py-2 small" href="index.php?export=excel&amp;scope=all">
                            <i class="bi bi-table text-success me-2"></i>Export Semua Keuangan
                        </a>
                    </li>
                    <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                    <li>
                        <a class="dropdown-item rounded-3 py-2 small" href="index.php?export=anggota">
                            <i class="bi bi-people-fill text-primary me-2"></i>Export Master Anggota
                        </a>
                    </li>
                </ul>
            </div>

            <a href="<?= e($print_report_url) ?>" id="btnNavPrintReport" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill px-3" title="Buka versi cetak resmi A4 / Simpan PDF">
                <i class="bi bi-printer-fill me-1"></i> Cetak PDF
            </a>

            <?php if ($role === 'bendahara'): ?>
                <form method="POST" action="index.php" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                    <input type="hidden" name="aksi" value="backup_sql">
                    <button type="submit" class="btn btn-sm btn-outline-info rounded-pill px-3">
                        <i class="bi bi-database-down me-1"></i> Backup DB
                    </button>
                </form>
            <?php endif; ?>

            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAnggota">
                <i class="bi bi-people-fill me-1"></i> Anggota
            </button>

            <?php
            $budget_alert_count = (int)($budget_monitoring['summary']['count_melebihi'] ?? 0)
                + (int)($budget_monitoring['summary']['count_peringatan'] ?? 0);
            ?>
            <button type="button" id="btnNavAnggaran" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAnggaran">
                <i class="bi bi-sliders2-vertical me-1"></i> Anggaran
                <?php if ($budget_alert_count > 0): ?>
                    <span class="badge bg-danger text-white rounded-pill ms-1"><?= $budget_alert_count ?></span>
                <?php endif; ?>
            </button>

            <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAuditLog">
                <i class="bi bi-journal-text me-1"></i> Audit Log
            </button>

            <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalGantiPassword">
                <i class="bi bi-key-fill me-1"></i> Ganti Password
            </button>

            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalLogout">
                <i class="bi bi-power me-1"></i> Keluar
            </button>
        </div>
    </div>
</nav>
