<h1 class="mb-4 text-lg font-semibold">Settings</h1>
<div class="grid items-start gap-5 lg:grid-cols-2">
    <form method="post" action="<?= e(url('/admin/settings')) ?>" class="card space-y-4 p-5">
        <?= csrf_field() ?>
        <?php if ($error !== ''): ?><p class="notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
        <div><label class="label" for="project_name">Project name</label><input class="field" id="project_name" name="project_name" required maxlength="80" value="<?= e($v['project_name']) ?>"></div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="label" for="period_from">Period from</label><input class="field" type="date" id="period_from" name="period_from" value="<?= e($v['period_from']) ?>"></div>
            <div><label class="label" for="period_to">Period to</label><input class="field" type="date" id="period_to" name="period_to" value="<?= e($v['period_to']) ?>"></div>
            <div><label class="label" for="last_date">Last date to submit</label><input class="field" type="date" id="last_date" name="last_date" value="<?= e($v['last_date']) ?>"></div>
        </div>
        <p class="hint">Team leads see the last date on their dashboard. They can still submit after it.</p>
        <fieldset class="space-y-4 border-t border-slate-200 pt-4">
            <legend class="label">Shown in the login page disclaimer</legend>
            <div><label class="label" for="host_name">Your name</label><input class="field" id="host_name" name="host_name" maxlength="120" value="<?= e($v['host_name']) ?>"></div>
            <div><label class="label" for="host_designation">Designation</label><input class="field" id="host_designation" name="host_designation" maxlength="120" value="<?= e($v['host_designation']) ?>"></div>
            <div><label class="label" for="host_contact">Contact (phone or email)</label><input class="field" id="host_contact" name="host_contact" maxlength="150" value="<?= e($v['host_contact']) ?>"><p class="hint">Anyone who opens the login page can see this.</p></div>
        </fieldset>
        <button class="btn btn-primary">Save settings</button>
    </form>
    <div class="space-y-5">
        <section class="card p-5">
            <h2 class="text-sm font-semibold">Download all data</h2>
            <p class="mt-1 text-sm text-slate-600">One CSV file with every person, score, remark and review. Written exam scores are downloaded from each exam in <a class="underline" href="<?= e(url('/admin/exams')) ?>">Exams</a>. Keep the files in a safe place.</p>
            <a class="btn btn-light mt-3" href="<?= e(url('/admin/export-all')) ?>"><?= icon('download') ?>Download CSV</a>
        </section>
        <section class="card border-rose-200 p-5">
            <h2 class="text-sm font-semibold text-rose-700">Erase all data</h2>
            <p class="mt-1 text-sm text-slate-600">Use this when the work is over. It permanently deletes all modules, personnel, assessments, reviews, employees, exams and exam scores. Login accounts and the activity log stay. Download the data first.</p>
            <form method="post" action="<?= e(url('/admin/erase')) ?>" class="mt-3 grid gap-3 sm:grid-cols-2" data-confirm="Erase everything?" data-confirm-text="All modules, personnel, assessments, reviews, employees, exams and exam scores will be deleted. This cannot be undone.">
                <?= csrf_field() ?>
                <div><label class="label" for="erase-password">Your password</label><input class="field" id="erase-password" name="password" type="password" autocomplete="current-password" required></div>
                <div><label class="label" for="word">Type ERASE</label><input class="field" id="word" name="word" autocomplete="off" required></div>
                <div><button class="btn btn-danger">Erase all data</button></div>
            </form>
        </section>
    </div>
</div>
