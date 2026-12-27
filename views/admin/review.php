<?php $v = $old ?: ['final_score' => $person['final_score'], 'review_reason' => $person['review_reason'], 'discussed_on' => $person['discussed_on'], 'employee_comments' => $person['employee_comments']]; ?>
<section class="card mb-4 p-4">
    <h2 class="text-sm font-semibold text-slate-700">Deputy Director review</h2>
    <p class="mt-1 text-xs text-slate-500">The team lead's score of <?= fmt_score($person['total']) ?> is always kept.<?php if ($person['final_score'] !== null): ?> Final grade: <?= e(App\Scoring::grade((float) $person['final_score'])) ?>.<?php endif ?></p>
    <?php if ($error !== ''): ?><p class="notice-error mt-3" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" action="<?= e(url("/admin/personnel/{$person['id']}/review")) ?>" class="mt-3 grid gap-4 sm:grid-cols-2">
        <?= csrf_field() ?>
        <div><label class="label" for="final_score">Final score, if changed (0 to 100)</label><input class="field" id="final_score" name="final_score" inputmode="decimal" value="<?= e($v['final_score']) ?>"></div>
        <div><label class="label" for="discussed_on">Discussed with the person on</label><input class="field" id="discussed_on" name="discussed_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($v['discussed_on']) ?>"></div>
        <div class="sm:col-span-2"><label class="label" for="review_reason">Reason for the change</label><textarea class="field" id="review_reason" name="review_reason" rows="2" maxlength="1000"><?= e($v['review_reason']) ?></textarea></div>
        <div class="sm:col-span-2"><label class="label" for="employee_comments">Person's comments</label><textarea class="field" id="employee_comments" name="employee_comments" rows="2" maxlength="4000"><?= e($v['employee_comments']) ?></textarea></div>
        <div><button class="btn btn-primary">Save review</button></div>
    </form>
</section>
<section class="card mb-4 p-4">
    <h2 class="text-sm font-semibold text-slate-700">Reopen for editing</h2>
    <form method="post" action="<?= e(url("/admin/personnel/{$person['id']}/reopen")) ?>" class="mt-2 flex flex-wrap items-end gap-2" data-confirm="Reopen this assessment?" data-confirm-text="The team lead will be able to edit it again and must submit it again. Any review saved above will be removed.">
        <?= csrf_field() ?>
        <div class="min-w-0 flex-1 basis-64"><label class="label" for="reason">Reason (kept in the activity log)</label><input class="field" id="reason" name="reason" required maxlength="300"></div>
        <button class="btn btn-danger">Reopen</button>
    </form>
</section>
