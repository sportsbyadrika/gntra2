<h1 class="mb-1 text-lg font-semibold">Written exams</h1>
<p class="mb-4 text-sm text-slate-500">Choose an exam to enter the scores.</p>
<section class="card overflow-hidden">
    <?php if (!$exams): ?><p class="p-8 text-center text-sm text-slate-500">No exam has been added yet. The administrator adds the exams.</p><?php else: ?>
    <table class="list-table">
        <thead><tr><th>Exam</th><th>Series</th><th>Total marks</th><th>Scores entered</th><th class="lg:text-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($exams as $x): ?>
            <tr>
                <td data-label="Exam"><a class="font-semibold text-blue-600 hover:underline" href="<?= e(url("/exams/{$x['id']}")) ?>"><?= e($x['name']) ?></a></td>
                <td data-label="Series"><?= (int) $x['series_count'] ?></td>
                <td data-label="Total marks"><?= fmt_marks($x['total_marks']) ?></td>
                <td data-label="Entered"><?= (int) $x['entered'] ?> of <?= (int) $x['employees'] ?></td>
                <td data-label="Actions"><div class="flex lg:justify-end"><a class="btn btn-light btn-sm" href="<?= e(url("/exams/{$x['id']}")) ?>"><?= icon('edit') ?>Enter scores</a></div></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</section>
