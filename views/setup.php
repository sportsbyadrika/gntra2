<div class="card p-6">
    <h1 class="text-lg font-semibold">Create the first admin</h1>
    <p class="mt-1 text-sm text-slate-500">This page works only once. The setup key is in <code>config/config.php</code> on your hosting account.</p>
    <?php if ($error !== ''): ?><p class="notice-error mt-4" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" action="<?= e(url('/setup')) ?>" class="mt-4 space-y-4">
        <?= csrf_field() ?>
        <div><label class="label" for="setup_key">Setup key</label><input class="field" id="setup_key" name="setup_key" type="password" autocomplete="off" required></div>
        <div><label class="label" for="name">Your name</label><input class="field" id="name" name="name" required maxlength="120" value="<?= e($old['name'] ?? '') ?>"></div>
        <div><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" autocomplete="username" required value="<?= e($old['email'] ?? '') ?>"></div>
        <div><label class="label" for="password">Password</label><input class="field" id="password" name="password" type="password" autocomplete="new-password" required minlength="10"><p class="hint">At least 10 characters, with a letter and a number.</p></div>
        <div><label class="label" for="confirm">Password again</label><input class="field" id="confirm" name="confirm" type="password" autocomplete="new-password" required></div>
        <button class="btn btn-primary w-full justify-center py-2.5">Create admin</button>
    </form>
</div>
