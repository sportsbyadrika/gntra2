<?php $hasSubs = (bool) array_filter(array_column($modules, 'subs')); ?>
<?php if ($people === 0): ?><?= App\View::part('lead/steps', ['step' => !$modules ? 1 : ($hasSubs ? 3 : 2)]) ?><?php endif ?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-lg font-semibold">Modules and Sub-Modules</h1>
    <?php if ($hasSubs): ?><a class="btn btn-primary" href="<?= e(url('/personnel/new')) ?>"><?= icon('user-add') ?>Next: add personnel</a><?php endif ?>
</div>

<form method="post" action="<?= e(url('/modules')) ?>" class="card mb-4 flex flex-wrap items-end gap-2 p-4">
    <?= csrf_field() ?>
    <div class="min-w-0 flex-1 basis-56"><label class="label" for="new-module">Add a module</label><input class="field" id="new-module" name="name" required maxlength="120" placeholder="For example, Building Permit"></div>
    <button class="btn btn-primary"><?= icon('plus') ?>Add module</button>
</form>

<?php if (!$modules): ?>
    <div class="card p-8 text-center text-sm text-slate-500">No module added yet. Add your first module above.</div>
<?php endif ?>

<?php foreach ($modules as $m): ?>
    <section class="card mb-4 overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            <form method="post" action="<?= e(url("/modules/{$m['id']}")) ?>" class="flex min-w-0 flex-1 items-center gap-2">
                <?= csrf_field() ?>
                <label class="sr-only" for="m<?= $m['id'] ?>">Module name</label>
                <input class="field max-w-sm font-semibold" id="m<?= $m['id'] ?>" name="name" required maxlength="120" value="<?= e($m['name']) ?>">
                <button class="btn btn-light">Save</button>
            </form>
            <?php if (!$m['subs']): ?>
                <form method="post" action="<?= e(url("/modules/{$m['id']}/delete")) ?>" data-confirm="Remove this module?" data-confirm-text="<?= e($m['name']) ?>">
                    <?= csrf_field() ?><button class="icon-btn text-rose-700" aria-label="Remove module <?= e($m['name']) ?>"><?= icon('trash') ?></button>
                </form>
            <?php endif ?>
        </div>
        <div class="divide-y divide-slate-100 px-4">
            <?php foreach ($m['subs'] as $s): ?>
                <div class="flex items-end gap-2 py-3">
                    <form method="post" action="<?= e(url("/sub-modules/{$s['id']}")) ?>" class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[1fr_1fr_auto_6rem] sm:items-end">
                        <?= csrf_field() ?>
                        <div><label class="label" for="s<?= $s['id'] ?>">Sub-Module</label><input class="field" id="s<?= $s['id'] ?>" name="name" required maxlength="120" value="<?= e($s['name']) ?>"></div>
                        <div><label class="label" for="l<?= $s['id'] ?>">Sub-Module Lead</label><input class="field" id="l<?= $s['id'] ?>" name="lead_name" required maxlength="120" value="<?= e($s['lead_name']) ?>"></div>
                        <button class="btn btn-light justify-center">Save</button>
                        <span class="pb-2 text-xs text-slate-500"><?= (int) $s['people'] ?> <?= (int) $s['people'] === 1 ? 'person' : 'people' ?></span>
                    </form>
                    <?php if (!$s['people']): ?>
                        <form method="post" action="<?= e(url("/sub-modules/{$s['id']}/delete")) ?>" data-confirm="Remove this sub-module?" data-confirm-text="<?= e($s['name']) ?>">
                            <?= csrf_field() ?><button class="icon-btn text-rose-700" aria-label="Remove sub-module <?= e($s['name']) ?>"><?= icon('trash') ?></button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <form method="post" action="<?= e(url("/modules/{$m['id']}/sub-modules")) ?>" class="grid gap-2 py-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <?= csrf_field() ?>
                <div><label class="label" for="ns<?= $m['id'] ?>">New Sub-Module</label><input class="field" id="ns<?= $m['id'] ?>" name="name" required maxlength="120"></div>
                <div><label class="label" for="nl<?= $m['id'] ?>">Sub-Module Lead</label><input class="field" id="nl<?= $m['id'] ?>" name="lead_name" required maxlength="120"></div>
                <button class="btn btn-primary justify-center"><?= icon('plus') ?>Add</button>
            </form>
        </div>
    </section>
<?php endforeach ?>
