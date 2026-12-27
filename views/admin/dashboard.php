<?php
$percent = $counts['all'] ? round($counts['submitted'] / $counts['all'] * 100) : 0;
$cards = [
    ['Team leads', count($leads), url('/admin/users'), 'text-slate-800'],
    ['Personnel', $counts['all'], url('/admin/personnel'), 'text-slate-800'],
    ['Pending', $counts['pending'], url('/admin/personnel', ['status' => 'pending']), 'text-amber-700'],
    ['Ongoing', $counts['ongoing'], url('/admin/personnel', ['status' => 'ongoing']), 'text-violet-700'],
    ['Submitted', $counts['submitted'], url('/admin/personnel', ['status' => 'submitted']), 'text-emerald-700'],
    ['Completed', $percent . '%', url('/admin/personnel'), 'text-blue-600'],
];
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold">Status of entries</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/users/new')) ?>"><?= icon('plus') ?>Add team lead</a>
</div>
<?php if ($noHost): ?><p class="notice-error mb-4">The login disclaimer needs your name, designation and contact. <a class="font-semibold underline" href="<?= e(url('/admin/settings')) ?>">Add them in Settings</a>.</p><?php endif ?>

<div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
    <?php foreach ($cards as [$label, $value, $href, $colour]): ?>
        <a href="<?= e($href) ?>" class="card p-4 hover:border-blue-300"><span class="block text-xs text-slate-500"><?= $label ?></span><span class="mt-1 block text-2xl font-semibold <?= $colour ?>"><?= e($value) ?></span></a>
    <?php endforeach ?>
</div>

<?php if ($flagged): ?>
    <section class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <h2 class="flex items-center gap-2 font-semibold"><?= icon('alert') ?>Scored 1 for integrity and data confidentiality</h2>
        <ul class="mt-1 list-disc pl-6"><?php foreach ($flagged as $p): ?><li><a class="underline" href="<?= e(url("/admin/personnel/{$p['id']}")) ?>"><?= e($p['name']) ?></a> (team lead: <?= e($p['user_name']) ?>)</li><?php endforeach ?></ul>
    </section>
<?php endif ?>

<section class="card overflow-hidden">
    <h2 class="border-b border-slate-200 px-4 py-2.5 text-sm font-semibold">Team leads</h2>
    <?php if (!$leads): ?>
        <p class="p-8 text-center text-sm text-slate-500">No team lead added yet. Add the first one to begin.</p>
    <?php else: ?>
    <table class="list-table">
        <thead><tr><th>Team lead</th><th>Modules</th><th>Personnel</th><th>Pending</th><th>Ongoing</th><th>Submitted</th><th>Progress</th><th>Last activity</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($leads as $l):
            $pc = $l['people'] ? round($l['submitted'] / $l['people'] * 100) : 0; ?>
            <tr>
                <td data-label="Team lead"><a class="font-semibold text-blue-600 hover:underline" href="<?= e(url('/admin/personnel', ['user' => $l['id']])) ?>"><?= e($l['name']) ?></a><span class="sub"><?= e($l['email']) ?><?= $l['is_active'] ? '' : ' (inactive)' ?></span></td>
                <td data-label="Modules"><?= $l['modules'] ? e($l['modules']) : '<span class="text-slate-500">None yet</span>' ?></td>
                <td data-label="Personnel"><?= (int) $l['people'] ?></td>
                <td data-label="Pending"><?= (int) $l['pending'] ?></td>
                <td data-label="Ongoing"><?= (int) $l['ongoing'] ?></td>
                <td data-label="Submitted"><?= (int) $l['submitted'] ?></td>
                <td data-label="Progress"><?php if (!$l['last_login_at']): ?><span class="badge bg-rose-50 text-rose-700">Not signed in yet</span><?php elseif (!$l['people']): ?><span class="badge bg-rose-50 text-rose-700">No personnel added</span><?php else: ?><?= $pc ?>%<progress class="bar" max="100" value="<?= $pc ?>" aria-label="<?= $pc ?>% submitted"></progress><?php endif ?></td>
                <td data-label="Last activity" class="whitespace-nowrap text-xs text-slate-500"><?= $l['last_activity'] > '2000-01-02' ? fmt_time($l['last_activity']) : 'Never' ?></td>
                <td data-label="Actions"><div class="flex lg:justify-end"><a class="icon-btn" title="View personnel" aria-label="View personnel of <?= e($l['name']) ?>" href="<?= e(url('/admin/personnel', ['user' => $l['id']])) ?>"><?= icon('eye') ?></a><a class="icon-btn" title="Edit" aria-label="Edit <?= e($l['name']) ?>" href="<?= e(url("/admin/users/{$l['id']}/edit")) ?>"><?= icon('edit') ?></a></div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
