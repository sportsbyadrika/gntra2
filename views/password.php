<div class="card max-w-md p-6">
    <h1 class="text-lg font-semibold"><?= e($title) ?></h1>
    <?php if ($first): ?><p class="mt-1 text-sm text-slate-500">You signed in with a temporary password. Choose your own before you continue. Do not use your official K-SMART or office password.</p><?php endif ?>
    <?php if ($error !== ''): ?><p class="notice-error mt-4" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" action="<?= e(url('/password')) ?>" class="mt-4 space-y-4">
        <?= csrf_field() ?>
        <div><label class="label" for="current"><?= $first ? 'Temporary password' : 'Current password' ?></label><input class="field" id="current" name="current" type="password" autocomplete="current-password" required></div>
        <div><label class="label" for="new">New password</label><input class="field" id="new" name="new" type="password" autocomplete="new-password" required minlength="10"><p class="hint">At least 10 characters, with a letter and a number.</p></div>
        <div><label class="label" for="confirm">New password again</label><input class="field" id="confirm" name="confirm" type="password" autocomplete="new-password" required></div>
        <button class="btn btn-primary">Save password</button>
    </form>
</div>
