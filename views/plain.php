<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | Performance Evaluation</title>
    <link rel="icon" href="<?= e(base_path()) ?>/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="flex min-h-screen flex-col">
<main class="mx-auto flex w-full flex-1 flex-col justify-center px-4 py-8 <?= !empty($wide) ? 'max-w-5xl' : 'max-w-md' ?>">
    <div class="mb-6 flex items-center gap-3">
        <span class="logo h-10 w-10 text-base">PE</span>
        <div>
            <div class="text-base font-semibold leading-tight">Performance Evaluation</div>
            <?php try { $project = setting('project_name'); } catch (Throwable) { $project = ''; } ?>
            <?php if ($project !== ''): ?><div class="text-xs text-slate-500">Project: <?= e($project) ?></div><?php endif ?>
        </div>
    </div>
    <?= App\View::part('flash') ?>
    <?= $content ?>
</main>
<?= App\View::part('footer') ?>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
