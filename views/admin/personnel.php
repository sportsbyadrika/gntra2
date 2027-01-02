<h1 class="sr-only">All personnel</h1>
<div class="mb-3 flex flex-wrap items-center gap-2">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'ongoing' => 'Ongoing', 'submitted' => 'Submitted'] as $code => $label): ?>
        <a class="tab <?= $filters['status'] === $code ? 'tab-active' : '' ?>" href="<?= e(url('/admin/personnel', ['status' => $code] + $filters)) ?>"><?= $label ?> <span class="tab-count"><?= $counts[$code ?: 'all'] ?></span></a>
    <?php endforeach ?>
    <span class="ml-auto text-xs text-slate-500">Showing <?= count($people) ?></span>
</div>
<form method="get" action="<?= e(url('/admin/personnel')) ?>" class="mb-4 flex flex-wrap gap-2" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input class="field field-sm w-full sm:w-52" type="search" name="q" placeholder="Search name or ID..." aria-label="Search name or ID" value="<?= e($filters['q']) ?>">
    <?php foreach ([['user', 'All team leads', $leads], ['module', 'All modules', $modules], ['sub_module', 'All sub-modules', $subs], ['category', 'All categories', ['empanelled' => 'Empanelled', 'on_role' => category_label('on_role')]], ['role', 'All roles', array_column($roles, 'label', 'code')]] as [$name, $all, $options]): ?>
        <select class="field field-sm w-auto max-w-[14rem]" name="<?= $name ?>" aria-label="<?= $all ?>"><option value=""><?= $all ?></option><?php foreach ($options as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($k, $filters[$name]) ?>><?= e($label) ?></option><?php endforeach ?></select>
    <?php endforeach ?>
    <button class="btn btn-light btn-sm">Search</button>
    <?php if (array_filter($filters)): ?><a class="btn btn-light btn-sm" href="<?= e(url('/admin/personnel')) ?>">Clear</a><?php endif ?>
    <a class="btn btn-light btn-sm sm:ml-auto" href="<?= e(url('/admin/personnel/export', $filters)) ?>"><?= icon('download') ?>Export CSV</a>
</form>
<section class="card overflow-hidden">
    <?php if (!$people): ?><p class="p-8 text-center text-sm text-slate-500">No personnel found.</p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Name</th><th>Status</th><th>Category / Role</th><th>Module / Sub-Module</th><th>Team lead</th><th>Answered</th><th>Total</th><th>Updated</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($people as $p): ?>
            <tr>
                <td data-label="Name"><a class="font-semibold text-blue-600 hover:underline" href="<?= e(url("/admin/personnel/{$p['id']}")) ?>"><?= e($p['name']) ?></a><span class="sub"><?= e($p['staff_code'] ?: $p['designation']) ?></span></td>
                <td data-label="Status"><?= status_badge($p['status']) ?></td>
                <td data-label="Category / Role"><span class="chip"><?= e($p['role_label']) ?></span><span class="sub"><?= category_label($p['category']) ?></span></td>
                <td data-label="Module"><span><?= e($p['module']) ?> / <?= e($p['sub_module']) ?></span><span class="sub">Lead: <?= e($p['sub_module_lead']) ?></span></td>
                <td data-label="Team lead"><?= e($p['user_name']) ?></td>
                <td data-label="Answered"><?= (int) $p['answered'] ?> of 20<progress class="bar" max="20" value="<?= (int) $p['answered'] ?>" aria-label="<?= (int) $p['answered'] ?> of 20 answered"></progress></td>
                <td data-label="Total"><?php if ($p['total'] !== null): ?><strong class="font-semibold"><?= fmt_score($p['final_score'] ?? $p['total']) ?></strong><span class="sub"><?= $p['final_score'] !== null ? 'Reviewed, was ' . fmt_score($p['total']) : e($p['grade']) ?></span><?php else: ?><span class="text-slate-500">Not submitted</span><?php endif ?></td>
                <td data-label="Updated" class="whitespace-nowrap text-xs text-slate-500"><?= fmt_time($p['updated_at']) ?: 'Not started' ?></td>
                <td data-label="Actions"><div class="flex lg:justify-end"><?php if ($p['status'] === 'submitted'): ?><a class="icon-btn" target="_blank" rel="noopener" title="Printable report" aria-label="Printable report of <?= e($p['name']) ?> (opens in a new tab)" href="<?= e(url("/admin/personnel/{$p['id']}/report")) ?>"><?= icon('print') ?></a><?php endif ?><a class="icon-btn" title="View" aria-label="View <?= e($p['name']) ?>" href="<?= e(url("/admin/personnel/{$p['id']}")) ?>"><?= icon('eye') ?></a><?php if ($p['status'] === 'submitted'): ?><a class="icon-btn" title="Edit entry" aria-label="Edit the entry of <?= e($p['name']) ?>" href="<?= e(url("/admin/personnel/{$p['id']}/edit")) ?>"><?= icon('edit') ?></a><?php endif ?><?= App\View::part('admin/delete-entry', ['id' => $p['id'], 'who' => $p['name'], 'lead' => $p['user_name'], 'from' => 'list', 'small' => 'icon-btn']) ?></div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
