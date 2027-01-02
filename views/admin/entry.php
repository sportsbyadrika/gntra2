<?php use App\Scoring; ?>
<div class="mx-auto max-w-4xl">
<a class="mb-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline" href="<?= e(url("/admin/personnel/{$person['id']}")) ?>"><?= icon('left') ?>Back to the entry</a>
<h1 class="text-lg font-semibold">Edit entry of <?= e($person['name']) ?></h1>
<p class="mb-4 text-sm text-slate-500">Team leader: <?= e($person['user_name']) ?>. Submitted on <?= fmt_time($person['submitted_at']) ?> with a score of <?= fmt_score($person['total']) ?>. The score is calculated again when you save.</p>
<form method="post" action="<?= e(url("/admin/personnel/{$person['id']}/edit")) ?>" class="space-y-4">
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?><p class="notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <section class="card grid gap-4 p-4 sm:grid-cols-3">
        <div><label class="label" for="name">Name</label><input class="field" id="name" name="name" required maxlength="120" value="<?= e($v['name']) ?>"></div>
        <div><label class="label" for="staff_code">Employee ID</label><input class="field" id="staff_code" name="staff_code" maxlength="50" value="<?= e($v['staff_code']) ?>"><p class="hint">Write it as in the employee list, so that the report finds the employee.</p></div>
        <div><label class="label" for="designation">Designation</label><input class="field" id="designation" name="designation" maxlength="120" value="<?= e($v['designation']) ?>"></div>
    </section>
    <section class="card overflow-hidden">
        <h2 class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">Scores</h2>
        <?php foreach ($questions as $q): $n = (int) $q['number']; ?>
            <fieldset class="border-b border-slate-100 px-4 py-4 last:border-0">
                <legend class="float-left w-full text-sm leading-relaxed"><strong class="font-semibold"><?= $n ?>. <?= e($q['title_en']) ?>.</strong> <?= e($q['text_en']) ?></legend>
                <div class="scores">
                    <?php foreach (Scoring::BUTTONS as $o => [$en]): $o = (string) $o; ?>
                        <label class="score"><input type="radio" name="answers[<?= $n ?>]" value="<?= $o ?>" required<?= (string) ($v['answers'][$n] ?? '') === $o ? ' checked' : '' ?>><span><b><?= $o ?></b><small><?= $en ?></small></span></label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        <?php endforeach ?>
    </section>
    <section class="card space-y-4 p-4">
        <h2 class="text-sm font-semibold text-slate-700">Remarks</h2>
        <?php foreach (Scoring::REMARKS as $field => [$label]): ?>
            <div><label class="label" for="<?= $field ?>"><?= e($label) ?></label><textarea class="field" id="<?= $field ?>" name="<?= $field ?>" rows="2" maxlength="4000"><?= e($v[$field]) ?></textarea></div>
        <?php endforeach ?>
        <div><label class="label" for="recommendation">Recommendation</label><select class="field" id="recommendation" name="recommendation" required><option value="">Choose</option><?php foreach (Scoring::RECOMMENDATIONS[$person['category']] as $r): ?><option<?= selected($r, $v['recommendation']) ?>><?= e($r) ?></option><?php endforeach ?></select></div>
    </section>
    <section class="card p-4">
        <label class="label" for="reason">Reason for the change (kept in the activity log)</label>
        <input class="field" id="reason" name="reason" required maxlength="200" value="<?= e($v['reason']) ?>">
        <div class="mt-4 flex gap-2"><button class="btn btn-primary">Save changes</button><a class="btn btn-light" href="<?= e(url("/admin/personnel/{$person['id']}")) ?>">Cancel</a></div>
    </section>
</form>
</div>
