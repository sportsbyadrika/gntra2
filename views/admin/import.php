<a class="mb-3 inline-flex items-center gap-1 text-sm text-blue-600 hover:underline" href="<?= e(url('/admin/users')) ?>"><?= icon('left') ?>Back to team leads</a>
<h1 class="mb-4 text-lg font-semibold">Upload team leads</h1>
<div class="grid items-start gap-5 lg:grid-cols-2">
    <form method="post" action="<?= e(url('/admin/users/import')) ?>" enctype="multipart/form-data" class="card space-y-4 p-5">
        <?= csrf_field() ?>
        <?php if ($errors): ?>
            <div class="notice-error" role="alert">
                <p class="font-semibold">Nobody was added. Please correct the file and upload it again.</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5"><?php foreach (array_slice($errors, 0, 30) as $x): ?><li class="break-words"><?= e($x) ?></li><?php endforeach ?></ul>
                <?php if (count($errors) > 30): ?><p class="mt-1">And <?= count($errors) - 30 ?> more.</p><?php endif ?>
            </div>
        <?php endif ?>
        <div>
            <label class="label" for="file">CSV file</label>
            <input class="field" id="file" name="file" type="file" accept=".csv,text/csv" required>
            <p class="hint">Up to <?= $limit ?> team leads in one file.</p>
        </div>
        <button class="btn btn-primary"><?= icon('upload') ?>Upload and add</button>
    </form>
    <section class="card p-5 text-sm">
        <h2 class="font-semibold">How to prepare the file</h2>
        <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-slate-700">
            <li>Download the sample file and open it in Excel or Google Sheets.</li>
            <li>Keep the first row: <strong>Name</strong>, <strong>Email</strong>, <strong>Mobile</strong>. Mobile can be left empty.</li>
            <li>Replace the two example rows with your team leads, one in each row.</li>
            <li>In Excel, save as <strong>CSV UTF-8 (Comma delimited)</strong>. In Google Sheets, choose File, Download, CSV.</li>
        </ol>
        <p class="mt-3 text-slate-600">If any row has a mistake, nobody is added and the row numbers are shown. A team lead whose email is already here is skipped and not changed.</p>
        <a class="btn btn-light mt-4" href="<?= e(url('/admin/users/import/sample')) ?>"><?= icon('download') ?>Download sample file</a>
    </section>
</div>
