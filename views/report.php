<?php
use App\Scoring;

$onRole = $person['category'] === 'on_role';
$details = array_filter([
    'Name' => $person['name'],
    $onRole ? 'Employee ID' : 'Empanelment ID' => $person['staff_code'],
    'Category' => category_label($person['category']),
    'Role' => $person['role_name'],
    'Designation' => $person['designation'],
    'Agency' => $person['agency'],
    'Project' => setting('project_name'),
    'Module' => $person['module'],
    'Sub-Module' => $person['sub_module'],
    'Sub-Module Lead' => $person['sub_module_lead'],
    'Main work assigned' => $person['main_work'],
    'Assessment period' => $person['period_from'] && $person['period_to'] ? fmt_date($person['period_from']) . ' to ' . fmt_date($person['period_to']) : '',
    'Assessed by (team lead)' => $person['user_name'],
    'Submitted on' => fmt_time($person['submitted_at']),
], static fn ($v) => (string) $v !== '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Evaluation - <?= e($person['name']) ?> - <?= date('Y-m-d', strtotime($person['submitted_at'])) ?></title>
    <link rel="icon" href="<?= e(base_path()) ?>/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="report-page">
<div class="report-bar">
    <p class="min-w-0 flex-1 basis-60">To keep a copy, press Print and choose <strong>Save as PDF</strong> as the printer.</p>
    <button type="button" class="btn btn-primary" data-print><?= icon('print') ?>Print</button>
</div>
<main class="report">
    <h1>Confidential Performance Evaluation</h1>
    <p class="report-group"><?= $onRole ? 'On-role Staff (IKM Employees): Part evaluation, not for any promotion' : 'Empanelled Staff: Performance evaluation' ?></p>

    <table>
        <?php foreach ($details as $label => $value): ?><tr><th scope="row"><?= e($label) ?></th><td><?= e($value) ?></td></tr><?php endforeach ?>
    </table>

    <section class="keep">
        <h2>Score</h2>
        <table>
            <tr><th scope="row">Common questions</th><td><?= $result['common'] ?> of 60</td></tr>
            <tr><th scope="row">Role questions</th><td><?= $result['role'] ?> of 40</td></tr>
            <?php if ($result['scored'] < 20): ?><tr><th scope="row">Marked NA</th><td><?= 20 - $result['scored'] ?> (left out of the total)</td></tr><?php endif ?>
            <tr class="report-total"><th scope="row">Total (out of 100)</th><td><strong><?= fmt_score($person['total']) ?></strong> <?= e($person['grade']) ?></td></tr>
            <?php if ($corrected): ?><tr><th scope="row">Correction</th><td>Corrected by the administrator on <?= fmt_time($corrected) ?></td></tr><?php endif ?>
            <tr><th scope="row">Recommendation</th><td><?= e($person['recommendation']) ?></td></tr>
        </table>
    </section>

    <?php foreach (['common' => 'Common questions (60 points)', 'role' => 'Questions for ' . $person['role_name'] . ' (40 points)'] as $section => $heading): ?>
        <h2><?= e($heading) ?></h2>
        <table class="report-questions">
            <thead><tr><th scope="col">Question</th><th scope="col">Score</th></tr></thead>
            <tbody>
            <?php foreach ($questions as $q): if ($q['section'] !== $section) { continue; }
                $value = $answers[(int) $q['number']] ?? ''; ?>
                <tr>
                    <td><strong><?= (int) $q['number'] ?>. <?= e($q['title_en']) ?>.</strong> <?= e($q['text_en']) ?><span class="report-ml" lang="ml"><strong><?= e($q['title_ml']) ?>:</strong> <?= e($q['text_ml']) ?></span></td>
                    <td><strong><?= e($value) ?></strong><span><?= $value === 'NA' ? 'Not applicable' : (Scoring::POINTS[$value] ?? '') ?></span></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    <?php endforeach ?>

    <h2>Remarks</h2>
    <table>
        <?php foreach (Scoring::REMARKS as $field => [$label]): ?>
            <tr><th scope="row"><?= e($label) ?></th><td class="whitespace-pre-line"><?= $person[$field] ? e($person[$field]) : 'Nothing entered' ?></td></tr>
        <?php endforeach ?>
    </table>

    <?php if ($withReview): ?>
        <section class="keep">
            <h2>Deputy Director review</h2>
            <table>
                <?php if ($person['final_score'] !== null): ?>
                    <tr class="report-total"><th scope="row">Final score</th><td><strong><?= fmt_score($person['final_score']) ?></strong> <?= e(Scoring::grade((float) $person['final_score'])) ?></td></tr>
                <?php endif ?>
                <?php if ($person['review_reason']): ?><tr><th scope="row">Reason for the change</th><td class="whitespace-pre-line"><?= e($person['review_reason']) ?></td></tr><?php endif ?>
                <?php if ($person['discussed_on']): ?><tr><th scope="row">Discussed with the person on</th><td><?= fmt_date($person['discussed_on']) ?></td></tr><?php endif ?>
                <?php if ($person['employee_comments']): ?><tr><th scope="row">Person's comments</th><td class="whitespace-pre-line"><?= e($person['employee_comments']) ?></td></tr><?php endif ?>
                <tr><th scope="row">Reviewed on</th><td><?= fmt_time($person['reviewed_at']) ?></td></tr>
            </table>
        </section>
    <?php endif ?>

    <p class="report-note">Points: 5 Outstanding, 4 Very good, 3 Good, 2 Needs improvement, 1 Unsatisfactory, NA Not applicable.<br>
        CONFIDENTIAL. From a personally hosted website. Not an official IKM or K-SMART document. Report opened on <?= fmt_time(date('Y-m-d H:i:s')) ?>.</p>
</main>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
