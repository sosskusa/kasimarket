<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$current = current_user();
$product_id = (int)($_POST['product_id'] ?? 0);
$reason     = $_POST['reason'] ?? '';
$description = trim($_POST['description'] ?? '');

if (!in_array($reason, ['spam', 'fraud', 'inappropriate', 'counterfeit', 'other'], true)) {
    set_flash('error', 'Please choose a valid reason.');
    header('Location: ' . BASE_URL . '/product.php?id=' . $product_id);
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO reports (reporter_id, reported_product_id, reason, description, status)
     VALUES (?, ?, ?, ?, "pending")'
);
$stmt->execute([$current['user_id'], $product_id, $reason, $description]);

set_flash('success', 'Thanks — your report has been submitted to our moderators.');
header('Location: ' . BASE_URL . '/product.php?id=' . $product_id);
exit;
