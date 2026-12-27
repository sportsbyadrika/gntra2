<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold">Team leads</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/users/new')) ?>"><?= icon('plus') ?>Add team lead</a>
</div>
<?php if ($issued): ?>
    <section class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
        <h2 class="font-semibold">Login details for <?= e($issued['name']) ?></h2>
        <p class="mt-1">Email: <strong><?= e($issued['email']) ?></strong></p>
        <p>Temporary password: <code class="rounded bg-white px-2 py-0.5 text-base font-semibold"><?= e($issued['password']) ?></code></p>
        <p class="mt-2">Copy it now. It is shown only once. The team lead must change it at the first sign-in.</p>
    </section>
<?php endif ?>
<section class="card overflow-hidden">
    <?php if (!$users): ?><p class="p-8 text-center text-sm text-slate-500">No team lead added yet.</p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Name</th><th>Status</th><th>Mobile</th><th>Personnel</th><th>Last sign-in</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="Name"><span class="font-semibold"><?= e($u['name']) ?></span><span class="sub"><?= e($u['email']) ?></span></td>
                <td data-label="Status"><span class="badge <?= $u['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td data-label="Mobile"><?= e($u['mobile']) ?></td>
                <td data-label="Personnel"><?= (int) $u['people'] ?></td>
                <td data-label="Last sign-in" class="text-xs text-slate-500"><?= fmt_time($u['last_login_at']) ?: 'Never' ?></td>
                <td data-label="Actions"><div class="flex flex-wrap gap-2 lg:justify-end">
                    <a class="btn btn-light btn-sm" href="<?= e(url("/admin/users/{$u['id']}/edit")) ?>"><?= icon('edit') ?>Edit</a>
                    <form method="post" action="<?= e(url("/admin/users/{$u['id']}/reset-password")) ?>" data-confirm="Reset the password of <?= e($u['name']) ?>?" data-confirm-text="A new temporary password will be shown to you once. The team lead will be signed out."><?= csrf_field() ?><button class="btn btn-light btn-sm">Reset password</button></form>
                </div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
