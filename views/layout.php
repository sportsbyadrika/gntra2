<?php
$user = App\Auth::user();
$isAdmin = App\Auth::isAdmin();
$isOfficial = $user['role'] === 'official';
$menu = match ($user['role']) {
    'admin' => [['dashboard', '/admin', 'home', 'Dashboard'], ['users', '/admin/users', 'user-add', 'Team leads'], ['personnel', '/admin/personnel', 'list', 'Personnel'], ['officials', '/admin/officials', 'users', 'Officials'], ['employees', '/admin/employees', 'id-card', 'Employees'], ['exams', '/admin/exams', 'exam', 'Exams'], ['reports', '/admin/reports', 'report', 'Reports'], ['activity', '/admin/activity', 'clock', 'Activity']],
    'official' => [['exams', '/exams', 'exam', 'Written exams']],
    default => [['dashboard', '/dashboard', 'home', 'Dashboard'], ['modules', '/modules', 'layers', 'Modules'], ['person', '/personnel/new', 'user-add', 'Add personnel']],
};
$nav ??= '';
?>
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
<body data-base="<?= e(base_path()) ?>" data-csrf="<?= e(App\Auth::csrf()) ?>" data-idle="<?= App\Auth::idleSeconds() ?>">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:p-2">Skip to content</a>

<header class="fixed inset-x-0 top-0 z-30 flex h-12 items-center gap-2 border-b border-slate-200 bg-white pl-2 pr-3 sm:gap-3">
    <button type="button" class="icon-btn" data-menu-toggle aria-label="Open menu" aria-expanded="false" aria-controls="drawer"><?= icon('menu', 'h-5 w-5') ?></button>
    <a href="<?= e(url('/')) ?>" class="flex min-w-0 items-center gap-2 border-slate-200 pr-3 lg:border-r">
        <span class="logo h-7 w-7 text-xs">PE</span>
        <span class="min-w-0 leading-tight">
            <span class="block truncate text-[13px] font-semibold">Performance Evaluation</span>
            <span class="block truncate text-[11px] text-slate-500">Project: <?= e(setting('project_name')) ?></span>
        </span>
    </a>
    <nav class="hidden items-center gap-1 <?= $isAdmin ? 'xl:flex' : 'lg:flex' ?>" aria-label="Main">
        <?php foreach ($menu as [$key, $path, , $label]): ?>
            <a href="<?= e(url($path)) ?>" class="rounded-md px-2.5 py-1.5 text-[13px] font-medium <?= $nav === $key ? 'bg-blue-50 text-blue-600' : 'text-slate-700 hover:bg-slate-50' ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach ?>
    </nav>
    <?php if (!$isOfficial): ?>
    <form method="get" action="<?= e(url($isAdmin ? '/admin/personnel' : '/dashboard')) ?>" class="relative ml-auto hidden md:block" role="search">
        <span class="pointer-events-none absolute left-2.5 top-2 text-slate-400"><?= icon('search', 'h-3.5 w-3.5') ?></span>
        <input name="q" type="search" class="h-7 w-52 <?= $isAdmin ? 'xl:w-40 2xl:w-52' : '' ?> rounded-md border border-slate-200 bg-slate-100 pl-8 pr-2 text-[13px] placeholder:text-slate-500" placeholder="Search personnel..." aria-label="Search personnel">
    </form>
    <?php endif ?>
    <details class="user-menu relative ml-auto <?= $isOfficial ? '' : 'md:ml-0' ?>">
        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-md px-1 py-1 md:border-l md:border-slate-200 md:pl-3">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-100 text-[11px] font-semibold text-blue-700"><?= e(initials($user['name'])) ?></span>
            <span class="hidden leading-tight sm:block">
                <span class="block max-w-[12rem] truncate text-[13px] font-semibold"><?= e($user['name']) ?></span>
                <span class="block text-[11px] text-slate-500"><?= $isAdmin ? 'Administrator' : ($isOfficial ? 'Official' : 'Team lead') ?></span>
            </span>
            <?= icon('down', 'h-3.5 w-3.5 text-slate-500') ?>
        </summary>
        <div class="absolute right-0 mt-1 w-48 rounded-lg border border-slate-200 bg-white p-1 text-sm shadow-lg">
            <a class="flex items-center gap-2 rounded-md px-3 py-2 hover:bg-slate-50" href="<?= e(url('/password')) ?>"><?= icon('lock') ?>Change password</a>
            <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?>
                <button class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left hover:bg-slate-50"><?= icon('logout') ?>Log out</button>
            </form>
        </div>
    </details>
</header>

<aside class="fixed bottom-0 left-0 top-12 z-20 hidden w-14 flex-col items-center gap-1 border-r border-slate-200 bg-white py-2 lg:flex" aria-label="Shortcuts">
    <?php foreach ($menu as [$key, $path, $ico, $label]): ?>
        <a href="<?= e(url($path)) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" class="flex h-9 w-10 items-center justify-center rounded-md <?= $nav === $key ? 'bg-blue-50 text-blue-600' : 'text-slate-500 hover:bg-slate-50' ?>"><?= icon($ico) ?></a>
    <?php endforeach ?>
    <?php if ($isAdmin): ?>
        <a href="<?= e(url('/admin/settings')) ?>" title="Settings" aria-label="Settings" class="mt-auto flex h-9 w-10 items-center justify-center rounded-md <?= $nav === 'settings' ? 'bg-blue-50 text-blue-600' : 'text-slate-500 hover:bg-slate-50' ?>"><?= icon('settings') ?></a>
    <?php endif ?>
</aside>

<div id="drawer" class="fixed inset-0 z-40 hidden" data-drawer>
    <div class="absolute inset-0 bg-slate-900/40" data-menu-close></div>
    <nav class="absolute inset-y-0 left-0 w-64 bg-white p-3 shadow-xl" aria-label="Menu">
        <button type="button" class="icon-btn mb-2" data-menu-close aria-label="Close menu"><?= icon('close', 'h-5 w-5') ?></button>
        <?php foreach (array_merge($menu, $isAdmin ? [['settings', '/admin/settings', 'settings', 'Settings']] : []) as [$key, $path, $ico, $label]): ?>
            <a href="<?= e(url($path)) ?>" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium <?= $nav === $key ? 'bg-blue-50 text-blue-600' : 'text-slate-700 hover:bg-slate-50' ?>"><?= icon($ico) ?><?= e($label) ?></a>
        <?php endforeach ?>
    </nav>
</div>

<div class="flex min-h-screen flex-col pt-12 lg:pl-14">
    <main id="main" class="flex-1 px-3 py-4 sm:px-4">
        <?= App\View::part('flash') ?>
        <?= $content ?>
    </main>
    <?= App\View::part('footer') ?>
</div>

<dialog id="confirm-box" class="dialog" aria-labelledby="confirm-title">
    <h2 id="confirm-title" class="text-base font-semibold"></h2>
    <p id="confirm-text" class="mt-2 whitespace-pre-line text-sm text-slate-600"></p>
    <div class="mt-5 flex justify-end gap-2">
        <button type="button" class="btn btn-light" data-confirm-no>Cancel</button>
        <button type="button" class="btn btn-primary" data-confirm-yes>Yes, continue</button>
    </div>
</dialog>
<dialog id="idle" class="dialog" aria-labelledby="idle-title">
    <h2 id="idle-title" class="text-base font-semibold">Are you still there?</h2>
    <p class="mt-2 text-sm text-slate-600">You will be signed out in 2 minutes because there has been no activity.</p>
    <div class="mt-5 flex justify-end"><button type="button" class="btn btn-primary" data-stay>Stay signed in</button></div>
</dialog>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
