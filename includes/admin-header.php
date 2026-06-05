<?php
require_once __DIR__ . '/auth.php';

// RBAC: only moderators and admins reach any /admin/ page.
require_role(['moderator', 'admin']);

$current = current_user();
$flash = get_flash();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . ' · ' : '' ?>Admin · <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="admin-body">

<header class="site-header">
    <div class="container">
        <a class="logo" href="<?= BASE_URL ?>/admin/index.php"><?= e(SITE_NAME) ?><span>.</span> Admin</a>
        <button class="menu-toggle" id="admin-sidebar-toggle" aria-label="Toggle navigation">☰ Menu</button>
        <nav class="nav-links">
            <a href="<?= BASE_URL ?>/index.php">View site</a>
            <a href="<?= BASE_URL ?>/logout.php">Sign out</a>
        </nav>
    </div>
</header>

<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="role-pill">
            <?= e($current['full_name']) ?><br>
            <span class="role"><?= strtoupper($current['role']) ?></span>
        </div>

        <div class="nav-section">Overview</div>
        <a href="<?= BASE_URL ?>/admin/index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">📊 Dashboard</a>

        <?php if ($current['role'] === 'admin'): ?>
            <div class="nav-section">User management</div>
            <a href="<?= BASE_URL ?>/admin/users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">👤 Users &amp; RBAC</a>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $current_page == 'categories.php' ? 'active' : '' ?>">🗂  Categories</a>
        <?php endif; ?>

        <div class="nav-section">Moderation</div>
        <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">🚩 Reports</a>
        <a href="<?= BASE_URL ?>/admin/products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>">📦 All listings</a>

        <?php if ($current['role'] === 'admin'): ?>
            <div class="nav-section">System</div>
            <a href="<?= BASE_URL ?>/admin/audit.php" class="<?= $current_page == 'audit.php' ? 'active' : '' ?>">📜 Audit log</a>
        <?php endif; ?>
    </aside>

    <main class="admin-main">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> auto-dismiss"><?= e($flash['message']) ?></div>
        <?php endif; ?>
