<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold">Employees</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/employees/import')) ?>"><?= icon('upload') ?>Upload CSV</a>
</div>
<div class="mb-3 flex flex-wrap items-center gap-2">
    <?php foreach (['' => 'All', 'empanelled' => category_label('empanelled'), 'on_role' => category_label('on_role')] as $code => $label): ?>
        <a class="tab <?= $filters['category'] === $code ? 'tab-active' : '' ?>" href="<?= e(url('/admin/employees', ['category' => $code] + $filters)) ?>"><?= e($label) ?> <span class="tab-count"><?= (int) $counts[$code] ?></span></a>
    <?php endforeach ?>
    <span class="ml-auto text-xs text-slate-500">Found <?= $found ?></span>
</div>
<form method="get" action="<?= e(url('/admin/employees')) ?>" class="mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="category" value="<?= e($filters['category']) ?>">
    <input class="field field-sm w-full sm:w-64" type="search" name="q" placeholder="Search name, employee ID or email..." aria-label="Search name, employee ID or email" value="<?= e($filters['q']) ?>">
    <button class="btn btn-light btn-sm">Search</button>
    <?php if (array_filter($filters)): ?><a class="btn btn-light btn-sm" href="<?= e(url('/admin/employees')) ?>">Clear</a><?php endif ?>
</form>
<section class="card overflow-hidden">
    <?php if (!$employees): ?><p class="p-8 text-center text-sm text-slate-500"><?= array_filter($filters) ? 'No employees found.' : 'No employees yet. Upload a CSV file to add them.' ?></p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Employee ID</th><th>Name</th><th>Email</th><th>Category</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($employees as $x): ?>
            <tr>
                <td data-label="Employee ID"><?= e($x['employee_code']) ?></td>
                <td data-label="Name"><span class="font-semibold"><?= e($x['name']) ?></span></td>
                <td data-label="Email" class="break-all"><?= e($x['email']) ?></td>
                <td data-label="Category"><span class="chip"><?= e(category_label($x['category'])) ?></span></td>
                <td data-label="Actions"><div class="flex items-center gap-1 lg:justify-end"><a class="icon-btn" title="Edit" aria-label="Edit <?= e($x['name']) ?>" href="<?= e(url("/admin/employees/{$x['id']}/edit")) ?>"><?= icon('edit') ?></a><?php if ($x['exams']): ?><span class="text-xs text-slate-500">Has exam scores</span><?php else: ?><form method="post" action="<?= e(url("/admin/employees/{$x['id']}/delete")) ?>" data-confirm="Remove <?= e($x['name']) ?>?"><?= csrf_field() ?><button class="icon-btn" title="Remove" aria-label="Remove <?= e($x['name']) ?>"><?= icon('trash') ?></button></form><?php endif ?></div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
<?= App\View::part('pages', ['path' => '/admin/employees', 'filters' => $filters, 'page' => $page, 'pages' => $pages]) ?>
