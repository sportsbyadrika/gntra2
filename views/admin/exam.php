<?php $editing = !empty($exam['id']); ?>
<h1 class="mb-4 text-lg font-semibold"><?= e($title) ?></h1>
<form method="post" action="<?= e(url($editing ? "/admin/exams/{$exam['id']}" : '/admin/exams')) ?>" class="card max-w-lg space-y-4 p-5">
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?><p class="notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <div><label class="label" for="name">Name of the exam</label><input class="field" id="name" name="name" required maxlength="120" value="<?= e($exam['name'] ?? '') ?>"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="series_count">Number of series</label><input class="field" id="series_count" name="series_count" type="number" min="1" max="<?= App\ExamSheet::MAX_SERIES ?>" required value="<?= e($exam['series_count'] ?? '') ?>"<?= $hasScores ? ' readonly' : '' ?>><?php if ($hasScores): ?><p class="hint">Cannot be changed, because scores have been entered.</p><?php endif ?></div>
        <div><label class="label" for="total_marks">Total marks</label><input class="field" id="total_marks" name="total_marks" inputmode="decimal" required maxlength="7" value="<?= e(is_numeric($exam['total_marks'] ?? '') ? fmt_marks($exam['total_marks']) : ($exam['total_marks'] ?? '')) ?>"></div>
    </div>
    <div>
        <label class="label" for="series_marks">Highest marks of each series (optional)</label>
        <input class="field" id="series_marks" name="series_marks" maxlength="200" placeholder="10,15,22,3" value="<?= e($exam['series_marks'] ?? '') ?>">
        <p class="hint">Separate them with commas. They must add up to the total marks. If this is empty, only the total is checked when scores are entered.</p>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-light" href="<?= e(url('/admin/exams')) ?>">Cancel</a></div>
</form>
