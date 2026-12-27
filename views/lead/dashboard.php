<?php
$groups = [
    'empanelled' => ['Empanelled Staff: Performance evaluation', 'text-amber-800'],
    'on_role'    => ['On-role Staff (IKM Employees): Part evaluation, not for any promotion', 'text-emerald-800'],
];
$lastDate = setting('last_date');
$late = $lastDate !== '' && $lastDate < date('Y-m-d');
$open = $counts['all'] - $counts['submitted'];
$confirmText = 'Once submitted, an assessment cannot be edited. Please check all scores before submitting.';
?>
<h1 class="sr-only">Dashboard</h1>
<?php if ($counts['all'] === 0): ?><?= App\View::part('lead/steps', ['step' => 3]) ?><?php elseif ($counts['pending'] === $counts['all']): ?><?= App\View::part('lead/steps', ['step' => 4]) ?><?php endif ?>

<div class="mb-3 flex flex-wrap items-center gap-2">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'ongoing' => 'Ongoing', 'submitted' => 'Submitted'] as $code => $label): ?>
        <a class="tab <?= $filters['status'] === $code ? 'tab-active' : '' ?>" href="<?= e(url('/dashboard', ['status' => $code] + $filters)) ?>"><?= $label ?> <span class="tab-count"><?= $counts[$code ?: 'all'] ?></span></a>
    <?php endforeach ?>
    <span class="ml-auto text-xs text-slate-500">Showing <?= count($people) ?> of <?= $counts['all'] ?></span>
</div>

<form method="get" action="<?= e(url('/dashboard')) ?>" class="mb-4 flex flex-wrap gap-2" data-auto-submit>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input class="field field-sm w-full sm:w-52" type="search" name="q" placeholder="Search name or ID..." aria-label="Search name or ID" value="<?= e($filters['q']) ?>">
    <select class="field field-sm w-auto" name="module" aria-label="Module"><option value="">All modules</option><?php foreach ($modules as $m): ?><option value="<?= $m['id'] ?>"<?= selected($m['id'], $filters['module']) ?>><?= e($m['name']) ?></option><?php endforeach ?></select>
    <select class="field field-sm w-auto" name="category" aria-label="Category"><option value="">All categories</option><option value="empanelled"<?= selected('empanelled', $filters['category']) ?>>Empanelled</option><option value="on_role"<?= selected('on_role', $filters['category']) ?>><?= category_label('on_role') ?></option></select>
    <select class="field field-sm w-auto" name="role" aria-label="Role"><option value="">All roles</option><?php foreach ($roles as $r): ?><option value="<?= e($r['code']) ?>"<?= selected($r['code'], $filters['role']) ?>><?= e($r['label']) ?></option><?php endforeach ?></select>
    <button class="btn btn-light btn-sm">Search</button>
    <?php if (array_filter($filters)): ?><a class="btn btn-light btn-sm" href="<?= e(url('/dashboard')) ?>">Clear</a><?php endif ?>
    <a class="btn btn-primary btn-sm sm:ml-auto" href="<?= e(url('/personnel/new')) ?>"><?= icon('plus') ?>Add personnel</a>
</form>

<?php if ($lastDate !== '' && $open > 0): ?>
    <p class="mb-3 flex items-center gap-2 text-sm <?= $late ? 'font-medium text-rose-700' : 'text-slate-600' ?>"><?= icon('clock') ?><?= $late ? 'The last date was ' . fmt_date($lastDate) . '. Please submit the remaining assessments soon.' : 'Last date for submission: ' . fmt_date($lastDate) ?></p>
<?php endif ?>

<?php if ($counts['all'] === 0): ?>
    <div class="card p-10 text-center">
        <p class="text-sm text-slate-600">Your modules are ready. Now add the people you will assess.</p>
        <a class="btn btn-primary mt-4" href="<?= e(url('/personnel/new')) ?>"><?= icon('user-add') ?>Add personnel</a>
    </div>
<?php else: ?>
    <?php if ($open > 0): ?>
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <?= icon('alert') ?>
            <span class="min-w-0 flex-1 basis-60"><?= e($confirmText) ?></span>
            <?php if ($ready): ?>
                <form method="post" action="<?= e(url('/submit-completed')) ?>" data-confirm="Submit <?= count($ready) ?> completed <?= count($ready) === 1 ? 'assessment' : 'assessments' ?>?" data-confirm-text="<?= e($confirmText . "\n\n" . implode("\n", array_column($ready, 'name'))) ?>">
                    <?= csrf_field() ?>
                    <?php foreach ($ready as $r): ?><input type="hidden" name="ids[]" value="<?= $r['id'] ?>"><?php endforeach ?>
                    <button class="btn btn-primary btn-sm">Submit all completed (<?= count($ready) ?>)</button>
                </form>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="mb-4 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= icon('lock') ?>All assessments have been submitted. They can no longer be edited. Thank you.</div>
    <?php endif ?>

    <?php foreach ($groups as $category => [$heading, $colour]):
        $rows = array_filter($people, static fn ($p) => $p['category'] === $category);
        if (!$rows) { continue; } ?>
        <section class="card mb-5 overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-2.5 text-sm font-semibold <?= $colour ?>"><?= e($heading) ?> <span class="font-normal text-slate-500">(<?= count($rows) ?>)</span></h2>
            <table class="list-table">
                <thead><tr><th>Name</th><th>Status</th><th>Role</th><th>Module / Sub-Module</th><th>Answered</th><th>Total</th><th>Updated</th><th class="lg:text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $p):
                    $done = $p['status'] === 'submitted';
                    $result = App\Scoring::calculate($answers[$p['assessment_id']]);
                    $total = $done ? $p['total'] : $result['total'];
                    $grade = $done ? $p['grade'] : $result['grade'];
                    $need = $missing[$p['id']] ?? []; ?>
                    <tr>
                        <td data-label="Name"><a class="font-semibold text-blue-600 hover:underline" href="<?= e(url("/personnel/{$p['id']}/assessment")) ?>"><?= e($p['name']) ?></a><span class="sub"><?= e($p['staff_code'] ?: $p['designation']) ?></span></td>
                        <td data-label="Status"><?= status_badge($p['status']) ?></td>
                        <td data-label="Role"><span class="chip"><?= e($p['role_label']) ?></span></td>
                        <td data-label="Module"><span><?= e($p['module']) ?> / <?= e($p['sub_module']) ?></span><span class="sub">Lead: <?= e($p['sub_module_lead']) ?></span></td>
                        <td data-label="Answered"><?= (int) $p['answered'] ?> of 20<progress class="bar" max="20" value="<?= (int) $p['answered'] ?>" aria-label="<?= (int) $p['answered'] ?> of 20 answered"></progress></td>
                        <td data-label="Total"><?php if ($total !== null): ?><strong class="font-semibold"><?= fmt_score($total) ?></strong><span class="sub"><?= e($grade) ?></span><?php else: ?><span class="text-slate-500">Incomplete</span><?php endif ?></td>
                        <td data-label="Updated" class="whitespace-nowrap text-xs text-slate-500"><?= fmt_time($p['updated_at']) ?: 'Not started' ?></td>
                        <td data-label="Actions">
                            <?php if ($done): ?>
                                <div class="flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end">
                                    <span class="flex max-w-[15rem] items-start gap-1.5 text-xs text-slate-600"><?= icon('lock', 'mt-0.5 h-3.5 w-3.5') ?>Submitted on <?= fmt_time($p['submitted_at']) ?>. This assessment can no longer be edited.</span>
                                    <span class="flex gap-2">
                                    <a class="btn btn-light btn-sm" href="<?= e(url("/personnel/{$p['id']}/assessment")) ?>"><?= icon('eye') ?>View</a>
                                    <a class="btn btn-light btn-sm" href="<?= e(url("/personnel/{$p['id']}/report")) ?>" target="_blank" rel="noopener" aria-label="Printable report of <?= e($p['name']) ?> (opens in a new tab)"><?= icon('print') ?>Report</a>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                                    <a class="icon-btn" href="<?= e(url("/personnel/{$p['id']}/edit")) ?>" title="Edit details" aria-label="Edit details of <?= e($p['name']) ?>"><?= icon('edit') ?></a>
                                    <a class="btn btn-sm <?= $need ? 'btn-primary' : 'btn-light' ?>" href="<?= e(url("/personnel/{$p['id']}/assessment")) ?>"><?= $p['status'] === 'pending' ? 'Start' : 'Continue' ?></a>
                                    <form method="post" action="<?= e(url("/personnel/{$p['id']}/submit")) ?>" data-confirm="Submit the assessment of <?= e($p['name']) ?>?" data-confirm-text="<?= e($confirmText) ?>">
                                        <?= csrf_field() ?><button class="btn btn-sm <?= $need ? 'btn-light' : 'btn-primary' ?>"<?= $need ? ' disabled aria-describedby="need' . $p['id'] . '"' : '' ?>>Submit</button>
                                    </form>
                                </div>
                                <?php if ($need && $p['status'] === 'ongoing'): ?><p id="need<?= $p['id'] ?>" class="mt-1 text-xs text-slate-500 lg:text-right">Still needed: <?= e(implode(', ', $need)) ?></p><?php elseif ($need): ?><span id="need<?= $p['id'] ?>" class="sr-only">Not started</span><?php endif ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </section>
    <?php endforeach ?>
    <?php if (!$people): ?><div class="card p-8 text-center text-sm text-slate-500">No one matches these filters. <a class="text-blue-600 underline" href="<?= e(url('/dashboard')) ?>">Show everyone</a></div><?php endif ?>
<?php endif ?>
