<?php $editing = !empty($user['id']); ?>
<h1 class="mb-4 text-lg font-semibold"><?= e($title) ?></h1>
<form method="post" action="<?= e(url($editing ? "/admin/users/{$user['id']}" : '/admin/users')) ?>" class="card max-w-lg space-y-4 p-5">
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?><p class="notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <div><label class="label" for="name">Name</label><input class="field" id="name" name="name" required maxlength="120" value="<?= e($user['name'] ?? '') ?>"></div>
    <div><label class="label" for="email">Email (used to sign in)</label><input class="field" id="email" name="email" type="email" required maxlength="190" value="<?= e($user['email'] ?? '') ?>"></div>
    <div><label class="label" for="mobile">Mobile number (optional)</label><input class="field" id="mobile" name="mobile" type="tel" maxlength="20" value="<?= e($user['mobile'] ?? '') ?>"></div>
    <?php if ($editing): ?>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="mt-1"<?= $user['is_active'] ? ' checked' : '' ?>> <span>Active<span class="block text-xs text-slate-500">An inactive team lead cannot sign in. Their entries are kept.</span></span></label>
    <?php else: ?><p class="hint">A temporary password will be created and shown to you once.</p><?php endif ?>
    <div class="flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-light" href="<?= e(url('/admin/users')) ?>">Cancel</a></div>
</form>
