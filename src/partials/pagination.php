<?php
// src/partials/pagination.php
// Variabel yang diharapkan: $pagination_meta, $page_param, $current_filters
$total_rows = (int)($pagination_meta['total_rows'] ?? 0);
$current_page = (int)($pagination_meta['current_page'] ?? 1);
$total_pages = (int)($pagination_meta['total_pages'] ?? 1);
$from = (int)($pagination_meta['from'] ?? 0);
$to = (int)($pagination_meta['to'] ?? 0);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-3 border-top border-secondary border-opacity-25"
     data-pagination-for="<?= e($page_param) ?>"
     data-current-page="<?= $current_page ?>"
     data-total-pages="<?= $total_pages ?>"
     data-total-rows="<?= $total_rows ?>">
    <span class="text-secondary small">
        <?php if ($total_rows > 0): ?>
            Menampilkan <strong class="text-light"><?= $from ?>–<?= $to ?></strong> dari <strong class="text-light"><?= $total_rows ?></strong> data
        <?php else: ?>
            Menampilkan <strong class="text-light">0</strong> data
        <?php endif; ?>
    </span>

    <?php if ($total_pages > 1): ?>
    <nav aria-label="Navigasi halaman <?= e($page_param) ?>">
        <ul class="pagination pagination-sm pagination-glass mb-0 gap-1">
            <?php
            $prev_disabled = $current_page <= 1;
            $next_disabled = $current_page >= $total_pages;
            $prev_url = build_query_url($current_filters, [$page_param => max(1, $current_page - 1)]);
            $next_url = build_query_url($current_filters, [$page_param => min($total_pages, $current_page + 1)]);

            $window_start = max(1, $current_page - 2);
            $window_end = min($total_pages, $current_page + 2);
            ?>
            <li class="page-item <?= $prev_disabled ? 'disabled' : '' ?>">
                <a class="page-link rounded-pill px-2" href="<?= $prev_disabled ? '#' : e($prev_url) ?>" aria-label="Halaman sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>

            <?php if ($window_start > 1): ?>
                <li class="page-item">
                    <a class="page-link rounded-pill" href="<?= e(build_query_url($current_filters, [$page_param => 1])) ?>">1</a>
                </li>
                <?php if ($window_start > 2): ?>
                    <li class="page-item disabled"><span class="page-link border-0 bg-transparent text-secondary">…</span></li>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($p = $window_start; $p <= $window_end; $p++): ?>
                <li class="page-item <?= $p === $current_page ? 'active' : '' ?>">
                    <a class="page-link rounded-pill" href="<?= e(build_query_url($current_filters, [$page_param => $p])) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($window_end < $total_pages): ?>
                <?php if ($window_end < $total_pages - 1): ?>
                    <li class="page-item disabled"><span class="page-link border-0 bg-transparent text-secondary">…</span></li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link rounded-pill" href="<?= e(build_query_url($current_filters, [$page_param => $total_pages])) ?>"><?= $total_pages ?></a>
                </li>
            <?php endif; ?>

            <li class="page-item <?= $next_disabled ? 'disabled' : '' ?>">
                <a class="page-link rounded-pill px-2" href="<?= $next_disabled ? '#' : e($next_url) ?>" aria-label="Halaman berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>
