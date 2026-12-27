<h1 class="mb-1 text-lg font-semibold">Activity log</h1>
<p class="mb-4 text-sm text-slate-500">The latest 300 entries.</p>
<section class="card overflow-hidden">
    <table class="list-table">
        <thead><tr><th>Date and time</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td data-label="Date and time" class="whitespace-nowrap text-xs"><?= fmt_time($r['created_at']) ?></td>
                <td data-label="User"><?= e($r['user_name'] ?? 'Not signed in') ?></td>
                <td data-label="Action"><span class="chip"><?= e(ucfirst(str_replace('_', ' ', $r['action']))) ?></span></td>
                <td data-label="Details" class="break-words"><?= e($r['detail']) ?></td>
                <td data-label="IP address" class="text-xs text-slate-500"><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</section>
