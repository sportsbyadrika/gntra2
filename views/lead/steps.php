<?php
/** Step guide shown until the first people are added. $step: current step, 1 to 4 */
$steps = ['Module', 'Sub-Module and Lead', 'Personnel', 'Assess'];
?>
<ol class="mb-4 flex flex-wrap items-center gap-x-2 gap-y-2 text-xs font-medium" aria-label="Steps to begin">
    <?php foreach ($steps as $i => $name): $n = $i + 1; ?>
        <li class="flex items-center gap-1.5 rounded-full border px-2.5 py-1 <?= $n === $step ? 'border-blue-600 bg-blue-600 text-white' : ($n < $step ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-500') ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
            <?= $n < $step ? icon('check', 'h-3 w-3') : "<span>$n</span>" ?><?= e($name) ?>
        </li>
    <?php endforeach ?>
</ol>
