<?php
/**
 * KasiMarket - Database Connection (PDO)
 * --------------------------------------------------------------
 * Edit the four constants below to match your environment.
 * Local XAMPP defaults: host=localhost, user=root, password=''
 * InfinityFree / shared host: replace with the credentials from
 *   your hosting control panel (MySQL Databases section).
 * --------------------------------------------------------------
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'kasimarket');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site-wide constants
define('SITE_NAME', 'KasiMarket');
define('SITE_TAGLINE', 'Buy and sell in your community');
define('CURRENCY_SYMBOL', 'R');

/**
 * BASE_URL — the URL path where the site is installed.
 *   Local XAMPP (localhost/kasimarket/):  '/kasimarket'
 *   Domain root (kasimarket.rf.gd):       ''
 * Change this one line when deploying to InfinityFree.
 */
define('BASE_URL', '/kasimarket');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // In production, log this and show a generic error page.
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
