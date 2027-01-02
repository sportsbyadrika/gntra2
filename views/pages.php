<?php if ($pages > 1): ?>
    <nav class="mt-4 flex items-center justify-center gap-3 text-sm" aria-label="Pages">
        <?php if ($page > 1): ?><a class="btn btn-light btn-sm" href="<?= e(url($path, $filters + ['page' => $page - 1])) ?>"><?= icon('left') ?>Previous</a><?php endif ?>
        <span class="text-slate-600">Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?><a class="btn btn-light btn-sm" href="<?= e(url($path, $filters + ['page' => $page + 1])) ?>">Next<?= icon('right') ?></a><?php endif ?>
    </nav>
<?php endif ?>
