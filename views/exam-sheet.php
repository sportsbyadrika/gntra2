<a class="mb-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline" href="<?= e(url($back)) ?>"><?= icon('left') ?>Back</a>
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-lg font-semibold"><?= e($exam['name']) ?></h1>
        <p class="text-sm text-slate-500"><?= (int) $exam['series_count'] ?> series, total marks <?= fmt_marks($exam['total_marks']) ?></p>
    </div>
    <?php if (!$editable): ?><div class="flex flex-wrap gap-2"><a class="btn btn-light" href="<?= e(url("$path/scores", $filters)) ?>"><?= icon('edit') ?>Edit scores</a><a class="btn btn-light" href="<?= e(url("$path/export")) ?>"><?= icon('download') ?>Export CSV</a></div><?php endif ?>
</div>
<div class="mb-3 flex flex-wrap items-center gap-2">
    <?php foreach (['' => 'All', 'pending' => 'Not entered', 'entered' => 'Entered'] as $code => $label): ?>
        <a class="tab <?= $filters['state'] === $code ? 'tab-active' : '' ?>" href="<?= e(url($path, ['state' => $code] + $filters)) ?>"><?= $label ?> <span class="tab-count"><?= $counts[$code] ?></span></a>
    <?php endforeach ?>
</div>
<form method="get" action="<?= e(url($path)) ?>" class="mb-4 flex flex-wrap gap-2" data-auto-submit>
    <input type="hidden" name="state" value="<?= e($filters['state']) ?>">
    <input class="field field-sm w-full sm:w-64" type="search" name="q" placeholder="Search name, employee ID or email..." aria-label="Search name, employee ID or email" value="<?= e($filters['q']) ?>">
    <select class="field field-sm w-auto" name="category" aria-label="Category"><option value="">All categories</option><?php foreach (['empanelled', 'on_role'] as $c): ?><option value="<?= $c ?>"<?= selected($c, $filters['category']) ?>><?= e(category_label($c)) ?></option><?php endforeach ?></select>
    <button class="btn btn-light btn-sm">Search</button>
    <?php if (array_filter($filters)): ?><a class="btn btn-light btn-sm" href="<?= e(url($path)) ?>">Clear</a><?php endif ?>
</form>
<?php if ($errors): ?>
    <div class="notice-error mb-4" role="alert">
        <p class="font-semibold">Nothing was saved yet. Please correct these and save again.</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5"><?php foreach ($errors as $x): ?><li class="break-words"><?= e($x) ?></li><?php endforeach ?></ul>
    </div>
<?php endif ?>
<?php if (!$rows): ?>
    <section class="card"><p class="p-8 text-center text-sm text-slate-500"><?= array_filter($filters) ? 'No employees found.' : 'The employee list is empty. ' . ($editable ? 'The administrator uploads it.' : 'Upload it in Employees.') ?></p></section>
<?php else: ?>
<?php if ($editable): ?><form method="post" action="<?= e(url($path, $filters + ['page' => $page])) ?>" data-marks autocomplete="off"><?= csrf_field() ?><?php endif ?>
    <section class="card overflow-hidden">
        <table class="list-table">
            <thead><tr><th>Employee</th><th>Category</th><th>Marks in each series</th><th>Total</th><?php if (!$editable): ?><th>Entered by</th><?php endif ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $id = (int) $r['id']; ?>
                <tr<?= isset($errors[$id]) ? ' class="bg-rose-50"' : '' ?>>
                    <td data-label="Employee"><span class="font-semibold"><?= e($r['name']) ?></span><span class="sub"><?= e($r['employee_code']) ?></span></td>
                    <td data-label="Category"><span class="chip"><?= e(category_label($r['category'])) ?></span></td>
                    <td data-label="Marks"><div class="flex flex-wrap gap-2">
                        <?php if ($editable): ?>
                            <input type="hidden" name="before[<?= $id ?>]" value="<?= e(implode(',', $r['marks'])) ?>">
                            <?php for ($i = 1; $i <= $exam['series_count']; $i++): $max = $exam['limits'][$i - 1] ?? null; ?>
                                <label class="text-[11px] text-slate-500">S<?= $i ?><?= $max !== null ? ' / ' . e($max) : '' ?>
                                    <input class="field field-sm w-16" name="marks[<?= $id ?>][<?= $i ?>]" inputmode="decimal" maxlength="7" aria-label="Series <?= $i ?>, <?= e($r['name']) ?>" value="<?= e($sent[$id][$i - 1] ?? $r['marks'][$i - 1] ?? '') ?>">
                                </label>
                            <?php endfor ?>
                        <?php elseif ($r['marks']): ?>
                            <?php foreach ($r['marks'] as $i => $m): ?><span class="chip">S<?= $i + 1 ?>: <?= e($m) ?></span><?php endforeach ?>
                        <?php else: ?><span class="text-slate-500">Not entered</span><?php endif ?>
                    </div></td>
                    <td data-label="Total" class="whitespace-nowrap"><strong class="font-semibold" data-row-total><?= fmt_marks($r['total']) ?></strong></td>
                    <?php if (!$editable): ?><td data-label="Entered by"><span><?= e($r['entered_by']) ?></span><span class="sub"><?= fmt_time($r['entered_at']) ?></span></td><?php endif ?>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </section>
<?php if ($editable): ?>
    <div class="sticky bottom-0 mt-3 flex flex-wrap items-center gap-3 border-t border-slate-200 bg-page py-3">
        <button class="btn btn-primary">Save scores</button>
        <span class="text-xs text-slate-500">Save before you open another page. Leave an employee empty if the scores are not ready.</span>
    </div>
</form>
<?php endif ?>
<?php endif ?>
<?= App\View::part('pages', ['path' => $path, 'filters' => $filters, 'page' => $page, 'pages' => $pages]) ?>
