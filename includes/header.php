<?php
require_once __DIR__ . '/auth.php';
$current = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KasiMarket - C2C marketplace for South Africa's informal economy">
    <title><?= isset($page_title) ? e($page_title) . ' · ' : '' ?><?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="logo" href="<?= BASE_URL ?>/index.php"><?= e(SITE_NAME) ?><span>.</span></a>

        <form class="nav-search" action="<?= BASE_URL ?>/search.php" method="get" role="search">
            <input type="text" id="nav-search-input" name="q"
                   placeholder="Search listings..."
                   value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
            <button type="submit">Search</button>
        </form>

        <button class="menu-toggle" aria-label="Open menu">☰ Menu</button>

        <nav class="nav-links">
            <a href="<?= BASE_URL ?>/index.php">Browse</a>

            <?php if ($current): ?>
                <a href="<?= BASE_URL ?>/messages.php">Messages</a>
                <?php if (user_has_role('seller', 'admin')): ?>
                    <a href="<?= BASE_URL ?>/seller/dashboard.php">Sell</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/seller/dashboard.php">Start selling</a>
                <?php endif; ?>

                <?php if (user_has_role('moderator', 'admin')): ?>
                    <a href="<?= BASE_URL ?>/admin/index.php">Admin</a>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/profile.php"><?= e($current['full_name']) ?></a>
                <a href="<?= BASE_URL ?>/logout.php">Sign out</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php">Sign in</a>
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container" style="padding-top: 16px;">
        <div class="alert alert-<?= e($flash['type']) ?> auto-dismiss"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>
