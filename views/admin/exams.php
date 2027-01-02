<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold">Exams</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/exams/new')) ?>"><?= icon('plus') ?>Add exam</a>
</div>
<section class="card overflow-hidden">
    <?php if (!$exams): ?><p class="p-8 text-center text-sm text-slate-500">No exam added yet.</p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Exam</th><th>Series</th><th>Total marks</th><th>Scores entered</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($exams as $x): ?>
            <tr>
                <td data-label="Exam"><a class="font-semibold text-blue-600 hover:underline" href="<?= e(url("/admin/exams/{$x['id']}")) ?>"><?= e($x['name']) ?></a></td>
                <td data-label="Series"><span><?= (int) $x['series_count'] ?></span><?php if ($x['series_marks'] !== ''): ?><span class="sub"><?= e(str_replace(',', ' + ', $x['series_marks'])) ?></span><?php endif ?></td>
                <td data-label="Total marks"><?= fmt_marks($x['total_marks']) ?></td>
                <td data-label="Entered"><?= (int) $x['entered'] ?> of <?= (int) $x['employees'] ?></td>
                <td data-label="Actions"><div class="flex flex-wrap gap-2 lg:justify-end">
                    <a class="btn btn-light btn-sm" href="<?= e(url("/admin/exams/{$x['id']}")) ?>"><?= icon('eye') ?>View scores</a>
                    <a class="btn btn-light btn-sm" href="<?= e(url("/admin/exams/{$x['id']}/edit")) ?>"><?= icon('edit') ?>Edit</a>
                    <?php if (!$x['entered']): ?><form method="post" action="<?= e(url("/admin/exams/{$x['id']}/delete")) ?>" data-confirm="Remove <?= e($x['name']) ?>?"><?= csrf_field() ?><button class="btn btn-danger btn-sm"><?= icon('trash') ?>Remove</button></form><?php endif ?>
                </div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
