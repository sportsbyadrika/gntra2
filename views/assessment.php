<?php
use App\Scoring;

$admin ??= false;
$submitted = $person['status'] === 'submitted';
$back = $admin ? '/admin/personnel' : '/dashboard';
$total = $submitted ? $person['total'] : $result['total'];
$grade = $submitted ? $person['grade'] : $result['grade'];
$onRole = $person['category'] === 'on_role';
?>
<div class="mx-auto max-w-4xl<?= $editable ? ' pb-24' : '' ?>"<?php if ($editable): ?> data-assessment="<?= e(url("/personnel/{$person['id']}/assessment")) ?>"<?php endif ?>>
    <a class="mb-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline" href="<?= e(url($back)) ?>"><?= icon('left') ?>Back to <?= $admin ? 'personnel' : 'dashboard' ?></a>

    <section class="card mb-4 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-semibold"><?= e($person['name']) ?></h1>
                <p class="text-sm font-medium <?= $onRole ? 'text-emerald-800' : 'text-amber-800' ?>"><?= $onRole ? 'On-role Staff (IKM Employees): Part evaluation, not for any promotion' : 'Empanelled Staff: Performance evaluation' ?></p>
            </div>
            <div class="text-right"><?= status_badge($person['status']) ?>
                <?php if ($total !== null && !$editable): ?><p class="mt-1 text-2xl font-semibold"><?= fmt_score($total) ?></p><p class="text-xs text-slate-500"><?= e($grade) ?></p><?php endif ?>
            </div>
        </div>
        <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
            <?php foreach (array_filter([
                'Role' => $person['role_name'], 'Module' => $person['module'], 'Sub-Module' => $person['sub_module'], 'Sub-Module Lead' => $person['sub_module_lead'],
                $onRole ? 'Employee ID' : 'Empanelment ID' => $person['staff_code'], 'Designation' => $person['designation'], 'Agency' => $person['agency'],
                'Main work' => $person['main_work'], 'Team lead' => $admin ? $person['user_name'] : '',
                'Period' => $person['period_from'] && $person['period_to'] ? fmt_date($person['period_from']) . ' to ' . fmt_date($person['period_to']) : '',
            ]) as $k => $v): ?>
                <div><dt class="text-xs text-slate-500"><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
            <?php endforeach ?>
        </dl>
    </section>

    <?php if ($submitted): ?>
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= icon('lock', 'mt-0.5 h-4 w-4') ?>Submitted on <?= fmt_time($person['submitted_at']) ?>. This assessment can no longer be edited<?= $admin ? ' by the team lead' : '' ?>.<?php if ($corrected = App\Assessments::correctedAt($person)): ?> Corrected by the administrator on <?= fmt_time($corrected) ?>.<?php endif ?></div>
        <div class="mb-4 flex flex-wrap gap-2"><a class="btn btn-primary" href="<?= e(url(($admin ? '/admin' : '') . "/personnel/{$person['id']}/report")) ?>" target="_blank" rel="noopener"><?= icon('print') ?>Printable report<span class="sr-only"> (opens in a new tab)</span></a><?php if ($admin): ?><a class="btn btn-light" href="<?= e(url("/admin/personnel/{$person['id']}/edit")) ?>"><?= icon('edit') ?>Edit entry</a><?php endif ?></div>
    <?php elseif (!$editable): ?>
        <div class="notice-info mb-4">The team lead has not submitted this assessment yet. The scores below may still change.</div>
    <?php endif ?>

    <?php if ($editable): ?>
        <section class="notice-info mb-4">
            <p class="font-semibold">How to score</p>
            <p class="mt-1">Choose one answer for each question. <strong>1</strong> is the lowest score and <strong>5</strong> is the highest. <strong>NA</strong> is left out of the total.</p>
            <p class="mt-1" lang="ml">ഓരോ ചോദ്യത്തിനും ഒരു ഉത്തരം തിരഞ്ഞെടുക്കുക. <strong>1</strong> ഏറ്റവും കുറഞ്ഞ സ്കോറും <strong>5</strong> ഏറ്റവും ഉയർന്ന സ്കോറുമാണ്. <strong>NA</strong> ആകെ സ്കോറിൽ ഉൾപ്പെടില്ല.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Do not reduce the score for sanctioned leave, including medical and maternity leave.</li>
                <li>Judge the whole period, not only the last month.</li>
                <li>Each answer is saved as soon as you choose it. You can stop and continue later.</li>
            </ul>
        </section>
    <?php endif ?>

    <?php foreach (['common' => 'Common questions (60 points)', 'role' => 'Questions for ' . $person['role_name'] . ' (40 points)'] as $section => $heading): ?>
        <section class="card mb-4 overflow-hidden">
            <h2 class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700"><?= e($heading) ?></h2>
            <?php foreach ($questions as $q): if ($q['section'] !== $section) { continue; }
                $n = (int) $q['number']; $value = $answers[$n] ?? null; ?>
                <fieldset class="border-b border-slate-100 px-4 py-4 last:border-0" id="q<?= $n ?>">
                    <legend class="float-left w-full text-sm leading-relaxed">
                        <span><strong class="font-semibold"><?= $n ?>. <?= e($q['title_en']) ?>.</strong> <?= e($q['text_en']) ?></span>
                        <span class="mt-1 block text-slate-600" lang="ml"><strong class="font-semibold"><?= e($q['title_ml']) ?>:</strong> <?= e($q['text_ml']) ?></span>
                    </legend>
                    <?php if ($editable): ?>
                        <div class="scores">
                            <?php foreach (Scoring::BUTTONS as $o => [$en, $ml]): $o = (string) $o; ?>
                                <label class="score"><input type="radio" name="q<?= $n ?>" value="<?= $o ?>" data-question="<?= $n ?>"<?= (string) $value === $o ? ' checked' : '' ?>><span><b><?= $o ?></b><small><?= $en ?></small><small lang="ml"><?= $ml ?></small></span></label>
                            <?php endforeach ?>
                        </div>
                        <?php if ($n === 4): ?><p class="notice-error mt-3 <?= $value === 1 ? '' : 'hidden' ?>" data-integrity role="alert">Inform the Deputy Director at once about this score.</p><?php endif ?>
                    <?php else: ?>
                        <p class="clear-both pt-2 text-sm"><?php if ($value === null): ?><span class="text-slate-500">Not answered</span><?php else: ?><span class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-md bg-blue-50 px-2 font-semibold text-blue-700"><?= e($value) ?></span> <span class="ml-1 text-slate-600"><?= $value === 'NA' ? 'Not applicable' : Scoring::POINTS[$value] ?></span><?php endif ?></p>
                    <?php endif ?>
                </fieldset>
            <?php endforeach ?>
        </section>
    <?php endforeach ?>

    <section class="card mb-4 p-4" id="remarks">
        <h2 class="mb-3 text-sm font-semibold text-slate-700">Remarks</h2>
        <div class="space-y-4">
            <?php foreach (Scoring::REMARKS as $field => [$label, $hint]): ?>
                <div>
                    <label class="label" for="<?= $field ?>"><?= e($label) ?><?php if ($field === 'evidence' && $editable): ?> <span class="font-normal text-rose-700" data-evidence-required<?= array_intersect($answers, [1, 2, 5]) ? '' : ' hidden' ?>>(required)</span><?php endif ?></label>
                    <?php if ($editable): ?>
                        <textarea class="field" id="<?= $field ?>" rows="<?= $field === 'evidence' ? 3 : 2 ?>" maxlength="4000" data-remark="<?= $field ?>"><?= e($person[$field]) ?></textarea>
                        <?php if ($hint !== ''): ?><p class="hint"><?= e($hint) ?></p><?php endif ?>
                    <?php else: ?><p class="whitespace-pre-line text-sm"><?= $person[$field] ? e($person[$field]) : '<span class="text-slate-500">Nothing entered</span>' ?></p><?php endif ?>
                </div>
            <?php endforeach ?>
            <div>
                <label class="label" for="recommendation">Recommendation<?= $editable ? ' <span class="font-normal text-rose-700">(required)</span>' : '' ?></label>
                <?php if ($editable): ?>
                    <select class="field" id="recommendation" data-remark="recommendation"><option value="">Choose</option><?php foreach (Scoring::RECOMMENDATIONS[$person['category']] as $r): ?><option<?= selected($r, $person['recommendation']) ?>><?= e($r) ?></option><?php endforeach ?></select>
                <?php else: ?><p class="text-sm"><?= $person['recommendation'] ? e($person['recommendation']) : '<span class="text-slate-500">Nothing entered</span>' ?></p><?php endif ?>
            </div>
        </div>
    </section>

    <?php if ($admin && $submitted): ?><?= App\View::part('admin/review', ['person' => $person, 'error' => $error, 'old' => $old]) ?><?php endif ?>

    <?php if ($admin): ?>
        <section class="card mb-4 p-4">
            <h2 class="text-sm font-semibold text-slate-700">Delete this entry</h2>
            <p class="mb-3 mt-1 text-sm text-slate-600">Use this for a wrong or repeated entry. It cannot be undone.</p>
            <?= App\View::part('admin/delete-entry', ['id' => $person['id'], 'who' => $person['name'], 'lead' => $person['user_name'], 'from' => 'list', 'small' => '']) ?>
        </section>
    <?php endif ?>

    <?php if (!$admin): ?>
        <nav class="mb-4 flex justify-between gap-2 text-sm" aria-label="Other people">
            <?= $previous ? '<a class="btn btn-light" href="' . e(url("/personnel/$previous/assessment")) . '">' . icon('left') . 'Previous person</a>' : '<span></span>' ?>
            <?= $next ? '<a class="btn btn-light" href="' . e(url("/personnel/$next/assessment")) . '">Next person' . icon('right') . '</a>' : '' ?>
        </nav>
    <?php endif ?>
</div>

<?php if ($editable): ?>
    <div class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white px-3 py-2.5 shadow-[0_-2px_8px_rgba(15,23,42,0.06)] lg:left-14">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-sm"><strong data-answered><?= $result['answered'] ?></strong> of 20 answered</p>
            <p class="text-sm" data-total><?= $total === null ? 'Incomplete' : 'Total ' . fmt_score($total) . ', ' . e($grade) ?></p>
            <p class="text-xs" data-save-state role="status"></p>
            <button type="button" class="btn btn-light btn-sm hidden" data-retry>Retry</button>
            <form method="post" action="<?= e(url("/personnel/{$person['id']}/submit")) ?>" class="ml-auto" data-submit-form data-confirm="Submit the assessment of <?= e($person['name']) ?>?" data-confirm-text="Once submitted, an assessment cannot be edited. Please check all scores before submitting.">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-sm" data-submit<?= $missing ? ' disabled' : '' ?>>Submit</button>
            </form>
            <p class="w-full text-xs text-slate-500" data-missing><?= $missing ? 'Still needed: ' . e(implode(', ', $missing)) : 'Complete. Check the scores, then submit.' ?></p>
        </div>
    </div>
<?php endif ?>
