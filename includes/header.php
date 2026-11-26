<?php
$page_title = $page_title ?? 'Pharmacy workspace';
$active_nav = $active_nav ?? '';
$signedInUser = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> · Generic Pharmacy</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <script defer src="<?= e(url('/assets/js/app.js')) ?>"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(url('/dashboard.php')) ?>">
            <span class="brand-mark">G</span><span><strong>Generic Pharmacy</strong><small>Sales & Inventory</small></span>
        </a>
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="sidebar-bottom">
            <div class="user-chip"><span class="avatar"><?= e(strtoupper(substr($signedInUser['full_name'] ?? 'U', 0, 1))) ?></span><span><strong><?= e($signedInUser['full_name'] ?? 'User') ?></strong><small><?= e(ucfirst($signedInUser['role'] ?? '')) ?></small></span></div>
            <a class="nav-link logout-link" href="<?= e(url('/logout.php')) ?>"><span class="nav-icon">↪</span>Sign out</a>
        </div>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu">☰</button>
            <div class="topbar-context"><span class="eyebrow">PHARMACY OPERATIONS</span><span><?= e(date('l, F j, Y')) ?></span></div>
            <a class="topbar-user" href="<?= e(url('/modules/settings/index.php')) ?>"><span class="avatar avatar-small"><?= e(strtoupper(substr($signedInUser['full_name'] ?? 'U', 0, 1))) ?></span><span><?= e($signedInUser['full_name'] ?? 'User') ?></span></a>
        </header>
