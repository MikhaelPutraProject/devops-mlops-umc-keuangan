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

            <a href="index.php?export=excel" class="btn btn-sm btn-outline-success rounded-pill px-3">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Download Excel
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
