<?php $mini = 'inline-flex h-6 w-6 items-center justify-center rounded text-slate-500 hover:bg-slate-100'; ?>
<a class="mb-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline" href="<?= e(url('/admin/reports')) ?>"><?= icon('left') ?>Back to reports</a>
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-lg font-semibold">Employees performance result</h1>
        <p class="text-sm text-slate-500">Team leader scores are out of 100, from submitted assessments only. With more than one entry, the average is shown. Total is the team leader score plus the exam result.</p>
    </div>
    <a class="btn btn-light" href="<?= e(url('/admin/reports/performance/export', $filters)) ?>"><?= icon('download') ?>Export CSV</a>
</div>
<form method="get" action="<?= e(url('/admin/reports/performance')) ?>" class="mb-4 flex flex-wrap items-center gap-2" data-auto-submit>
    <input class="field field-sm w-full sm:w-64" type="search" name="q" placeholder="Search name, employee ID or email..." aria-label="Search name, employee ID or email" value="<?= e($filters['q']) ?>">
    <select class="field field-sm w-auto" name="category" aria-label="Category"><option value="">All categories</option><?php foreach (['empanelled', 'on_role'] as $c): ?><option value="<?= $c ?>"<?= selected($c, $filters['category']) ?>><?= e(category_label($c)) ?></option><?php endforeach ?></select>
    <select class="field field-sm w-auto" name="missing" aria-label="Missing results"><option value="">All results</option><?php foreach (App\PerformanceReport::MISSING as $k => $label): ?><option value="<?= $k ?>"<?= selected($k, $filters['missing']) ?>><?= e($label) ?></option><?php endforeach ?></select>
    <button class="btn btn-light btn-sm">Search</button>
    <?php if (array_filter($filters)): ?><a class="btn btn-light btn-sm" href="<?= e(url('/admin/reports/performance')) ?>">Clear</a><?php endif ?>
    <span class="ml-auto text-xs text-slate-500">Employees: <?= $found ?></span>
</form>
<?php if ($unmatched): ?>
    <details class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <summary class="flex cursor-pointer items-center gap-2 font-semibold"><?= icon('alert') ?>Submitted assessments not in this report: <?= count($unmatched) ?></summary>
        <p class="mt-2">No single employee in the master has the same employee ID, or the same name and category. Open the entry and choose Edit entry to correct the ID, or delete an entry that is not needed.</p>
        <ul class="mt-2 list-disc space-y-0.5 pl-5"><?php foreach ($unmatched as $p): ?><li><a class="underline" href="<?= e(url("/admin/personnel/{$p['id']}")) ?>"><?= e($p['name']) ?></a> (ID: <?= e($p['staff_code'] ?: 'not entered') ?>, <?= e(category_label($p['category'])) ?>, team leader: <?= e($p['lead_name']) ?>, score <?= fmt_score($p['total']) ?>)</li><?php endforeach ?></ul>
    </details>
<?php endif ?>
<section class="card overflow-hidden">
    <?php if (!$rows): ?><p class="p-8 text-center text-sm text-slate-500"><?= array_filter($filters) ? 'No employees found.' : 'The employee list is empty. Upload it in Employees.' ?></p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Name</th><th>Employee ID</th><th>Category</th><th>Team leader</th><th>Team leader score</th><th>Exam result</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $n = count($r['entries']); ?>
            <tr>
                <td data-label="Name"><span><span class="font-semibold"><?= e($r['name']) ?></span> <a class="<?= $mini ?>" title="Edit employee" aria-label="Edit employee <?= e($r['name']) ?>" href="<?= e(url("/admin/employees/{$r['id']}/edit")) ?>"><?= icon('edit', 'h-3.5 w-3.5') ?></a></span></td>
                <td data-label="Employee ID"><?= e($r['employee_code']) ?></td>
                <td data-label="Category"><span class="chip"><?= e(category_label($r['category'])) ?></span></td>
                <td data-label="Team leader"><div class="space-y-1"><?php foreach ($r['entries'] as $p): ?>
                    <div><a class="text-blue-600 hover:underline" href="<?= e(url("/admin/personnel/{$p['id']}")) ?>"><?= e($p['lead_name']) ?></a><?= $n > 1 ? ' (' . fmt_score($p['total']) . ')' : '' ?> <a class="<?= $mini ?>" title="Edit entry" aria-label="Edit the entry by <?= e($p['lead_name']) ?>" href="<?= e(url("/admin/personnel/{$p['id']}/edit")) ?>"><?= icon('edit', 'h-3.5 w-3.5') ?></a><?= App\View::part('admin/delete-entry', ['id' => $p['id'], 'who' => $p['name'], 'lead' => $p['lead_name'], 'from' => 'report', 'small' => $mini]) ?><?php if ($p['by_name']): ?><span class="sub">Matched by name</span><?php elseif ($p['other_name']): ?><span class="sub">Same ID, entered as <?= e($p['name']) ?></span><?php endif ?></div>
                <?php endforeach ?></div></td>
                <td data-label="Score"><?php if ($n): ?><strong class="font-semibold"><?= fmt_score($r['average']) ?></strong><?php if ($n > 1): ?><span class="sub">Average of <?= $n ?> entries</span><?php endif ?><?php else: ?><span class="text-slate-500">Not submitted</span><?php endif ?></td>
                <td data-label="Exam result"><div class="space-y-1"><?php foreach ($exams as $x): $mark = $r['exams'][$x['id']] ?? null; ?>
                    <div><?php if ($mark !== null): ?><strong class="font-semibold"><?= fmt_marks($mark) ?></strong> of <?= fmt_marks($x['total_marks']) ?><?php else: ?><span class="text-slate-500">Not entered</span><?php endif ?> <a class="<?= $mini ?>" title="Edit exam marks" aria-label="Edit <?= e($x['name']) ?> marks of <?= e($r['name']) ?>" href="<?= e(url("/admin/exams/{$x['id']}/scores", ['q' => $r['employee_code']])) ?>"><?= icon('edit', 'h-3.5 w-3.5') ?></a><span class="sub"><?= e($x['name']) ?></span></div>
                <?php endforeach ?><?php if (!$exams): ?><span class="text-slate-500">Not entered</span><?php endif ?></div></td>
                <td data-label="Total"><div><?php if ($r['total'] !== null): ?><strong class="text-base font-semibold"><?= fmt_marks($r['total']) ?></strong> of <?= fmt_marks($marks) ?><?php endif ?><?php if ($r['incomplete']): ?><span class="sub">Incomplete</span><?php endif ?></div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
<?= App\View::part('pages', ['path' => '/admin/reports/performance', 'filters' => $filters, 'page' => $page, 'pages' => $pages]) ?>
