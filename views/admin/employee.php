<h1 class="mb-4 text-lg font-semibold">Edit employee</h1>
<form method="post" action="<?= e(url("/admin/employees/{$id}/edit")) ?>" class="card max-w-lg space-y-4 p-5">
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?><p class="notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <div><label class="label" for="code">Employee ID</label><input class="field" id="code" name="code" required maxlength="40" value="<?= e($v['code']) ?>"></div>
    <div><label class="label" for="name">Name</label><input class="field" id="name" name="name" required maxlength="120" value="<?= e($v['name']) ?>"></div>
    <div><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" required maxlength="190" value="<?= e($v['email']) ?>"></div>
    <div><label class="label" for="category">Category</label><select class="field" id="category" name="category" required><?php foreach (['empanelled', 'on_role'] as $c): ?><option value="<?= $c ?>"<?= selected($c, $v['category']) ?>><?= e(category_label($c)) ?></option><?php endforeach ?></select></div>
    <div class="flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-light" href="<?= e(url('/admin/employees')) ?>">Cancel</a></div>
</form>
