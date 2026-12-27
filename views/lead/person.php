<?php
$editing = !empty($person['id']);
$p = static fn (string $k) => e($person[$k] ?? '');
?>
<h1 class="mb-4 text-lg font-semibold"><?= e($title) ?></h1>
<form method="post" action="<?= e(url($editing ? "/personnel/{$person['id']}" : '/personnel')) ?>" class="card max-w-3xl p-5" data-person-form>
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?><p class="notice-error mb-4" role="alert"><?= e($error) ?></p><?php endif ?>
    <?php if (!empty($person['ask_role'])): ?>
        <label class="mb-4 flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_role" value="1" class="mt-1"> <span>Yes, change the role and remove the answers that no longer apply.</span></label>
    <?php endif ?>

    <fieldset class="mb-4">
        <legend class="label">Category</legend>
        <div class="flex flex-wrap gap-2">
            <?php foreach (['empanelled' => 'Performance evaluation', 'on_role' => 'Part evaluation, not for any promotion'] as $code => $note): ?>
                <label class="choice"><input type="radio" name="category" value="<?= $code ?>" required<?= ($person['category'] ?? '') === $code ? ' checked' : '' ?>> <span><strong class="font-semibold"><?= category_label($code) ?></strong><span class="block text-xs text-slate-500"><?= $note ?></span></span></label>
            <?php endforeach ?>
        </div>
    </fieldset>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="role_id">Role</label>
            <select class="field" id="role_id" name="role_id" required>
                <option value="">Choose</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" data-empanelled="<?= (int) $r['allows_empanelled'] ?>" data-on_role="<?= (int) $r['allows_on_role'] ?>"<?= selected($r['id'], $person['role_id'] ?? '') ?>><?= e($r['label'] === 'Help Desk' ? 'Help Desk (Building Permit)' : $r['label']) ?></option>
                <?php endforeach ?>
            </select>
            <p class="hint">QA is for On-role (IKM Employees) staff only. UI-UX and Help Desk are for Empanelled staff only.</p>
        </div>
        <div>
            <label class="label" for="sub_module_id">Module and Sub-Module</label>
            <select class="field" id="sub_module_id" name="sub_module_id" required>
                <option value="">Choose</option>
                <?php foreach ($modules as $m): ?>
                    <optgroup label="<?= e($m['name']) ?>">
                        <?php foreach ($m['subs'] as $s): ?><option value="<?= $s['id'] ?>" data-lead="<?= e($s['lead_name']) ?>"<?= selected($s['id'], $person['sub_module_id'] ?? '') ?>><?= e($s['name']) ?></option><?php endforeach ?>
                    </optgroup>
                <?php endforeach ?>
            </select>
            <p class="hint">Sub-Module Lead: <span data-lead-name>choose a sub-module</span></p>
        </div>
        <div><label class="label" for="name">Name</label><input class="field" id="name" name="name" required maxlength="120" value="<?= $p('name') ?>"></div>
        <div><label class="label" for="staff_code"><span data-code-label>Employee ID or empanelment ID</span></label><input class="field" id="staff_code" name="staff_code" maxlength="50" value="<?= $p('staff_code') ?>"></div>
        <div><label class="label" for="designation">Designation</label><input class="field" id="designation" name="designation" maxlength="120" value="<?= $p('designation') ?>"></div>
        <div data-agency><label class="label" for="agency">Agency (empanelled staff only)</label><input class="field" id="agency" name="agency" maxlength="150" value="<?= $p('agency') ?>"></div>
        <div class="sm:col-span-2"><label class="label" for="main_work">Main work assigned</label><input class="field" id="main_work" name="main_work" maxlength="250" value="<?= $p('main_work') ?>"></div>
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        <button class="btn btn-primary"><?= $editing ? 'Save changes' : 'Save' ?></button>
        <?php if (!$editing): ?><button class="btn btn-light" name="next" value="another">Save and add another</button><?php endif ?>
        <a class="btn btn-light" href="<?= e(url('/dashboard')) ?>">Cancel</a>
    </div>
</form>

<?php if ($editing): ?>
    <form method="post" action="<?= e(url("/personnel/{$person['id']}/delete")) ?>" class="mt-4 max-w-3xl" data-confirm="Remove <?= $p('name') ?>?" data-confirm-text="<?= ($person['status'] ?? '') === 'ongoing' ? 'The assessment already started for this person will also be deleted. This cannot be undone.' : 'This cannot be undone.' ?>">
        <?= csrf_field() ?><button class="btn btn-danger"><?= icon('trash') ?>Remove this person</button>
    </form>
<?php endif ?>
