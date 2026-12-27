<?php
$styles = ['success' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'error' => 'border-rose-200 bg-rose-50 text-rose-800', 'info' => 'border-blue-200 bg-blue-50 text-blue-800'];
$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
foreach ($messages as [$type, $message]): ?>
    <div class="mb-3 flex items-start gap-2 rounded-lg border px-3 py-2.5 text-sm <?= $styles[$type] ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <?= icon($type === 'success' ? 'check' : ($type === 'error' ? 'alert' : 'info'), 'mt-0.5 h-4 w-4') ?>
        <span><?= e($message) ?></span>
    </div>
<?php endforeach ?>
