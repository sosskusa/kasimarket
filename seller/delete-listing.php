<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$current = current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product || ($product['seller_id'] != $current['user_id'] && $current['role'] !== 'admin')) {
    set_flash('error', 'Not found or unauthorised.');
    header('Location: ' . BASE_URL . '/seller/dashboard.php');
    exit;
}

// Soft-delete: keep the row but mark removed.
$pdo->prepare('UPDATE products SET status = "removed" WHERE product_id = ?')->execute([$id]);

set_flash('success', 'Listing removed.');
header('Location: ' . BASE_URL . '/seller/dashboard.php');
exit;
