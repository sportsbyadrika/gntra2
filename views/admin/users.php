<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold"><?= e($title) ?></h1>
    <div class="flex flex-wrap gap-2">
        <?php if ($role === 'lead'): ?><a class="btn btn-light" href="<?= e(url('/admin/users/import')) ?>"><?= icon('upload') ?>Upload CSV</a><?php endif ?>
        <a class="btn btn-primary" href="<?= e(url("$path/new")) ?>"><?= icon('plus') ?>Add <?= e($label) ?></a>
    </div>
</div>
<?php if (count($issued) === 1): $one = $issued[0]; ?>
    <section class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
        <h2 class="font-semibold">Login details for <?= e($one['name']) ?></h2>
        <p class="mt-1">Email: <strong><?= e($one['email']) ?></strong></p>
        <p>Temporary password: <code class="rounded bg-white px-2 py-0.5 text-base font-semibold"><?= e($one['password']) ?></code></p>
        <p class="mt-2">Copy it now. It is shown only once. The <?= e($label) ?> must change it at the first sign-in.</p>
    </section>
<?php elseif ($issued): ?>
    <section class="mb-4 overflow-hidden rounded-lg border border-emerald-300 bg-emerald-50 text-sm text-emerald-900">
        <div class="flex flex-wrap items-center gap-3 p-4">
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="font-semibold">Login details for <?= count($issued) ?> team leads</h2>
                <p class="mt-1">Download or copy them now. They are shown only once. Send each password privately to that person, and delete the file afterwards.</p>
            </div>
            <button type="button" class="btn btn-primary" data-download-issued><?= icon('download') ?>Download list</button>
        </div>
        <div class="bg-white text-slate-800">
            <table class="list-table" data-issued>
                <thead><tr><th>Name</th><th>Email</th><th>Temporary password</th></tr></thead>
                <tbody><?php foreach ($issued as $i): ?><tr><td data-label="Name"><?= e($i['name']) ?></td><td data-label="Email" class="break-all"><?= e($i['email']) ?></td><td data-label="Password"><code class="font-semibold"><?= e($i['password']) ?></code></td></tr><?php endforeach ?></tbody>
            </table>
        </div>
    </section>
<?php endif ?>
<section class="card overflow-hidden">
    <?php if (!$users): ?><p class="p-8 text-center text-sm text-slate-500">No <?= e($label) ?> added yet.</p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Name</th><th>Status</th><th>Mobile</th><?php if ($role === 'lead'): ?><th>Personnel</th><?php endif ?><th>Last sign-in</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="Name"><span class="font-semibold"><?= e($u['name']) ?></span><span class="sub"><?= e($u['email']) ?></span></td>
                <td data-label="Status"><span class="badge <?= $u['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td data-label="Mobile"><?= e($u['mobile']) ?></td>
                <?php if ($role === 'lead'): ?><td data-label="Personnel"><?= (int) $u['people'] ?></td><?php endif ?>
                <td data-label="Last sign-in" class="text-xs text-slate-500"><?= fmt_time($u['last_login_at']) ?: 'Never' ?></td>
                <td data-label="Actions"><div class="flex flex-wrap gap-2 lg:justify-end">
                    <a class="btn btn-light btn-sm" href="<?= e(url("/admin/users/{$u['id']}/edit")) ?>"><?= icon('edit') ?>Edit</a>
                    <form method="post" action="<?= e(url("/admin/users/{$u['id']}/reset-password")) ?>" data-confirm="Reset the password of <?= e($u['name']) ?>?" data-confirm-text="A new temporary password will be shown to you once. The <?= e($label) ?> will be signed out."><?= csrf_field() ?><button class="btn btn-light btn-sm">Reset password</button></form>
                </div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
