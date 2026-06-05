<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo json_encode(['results' => []]); exit; }

$stmt = $pdo->prepare(
    'SELECT product_id AS id, title, price
     FROM products
     WHERE status = "active" AND title LIKE ?
     ORDER BY view_count DESC
     LIMIT 6'
);
$stmt->execute(['%' . $q . '%']);

echo json_encode(['results' => $stmt->fetchAll()]);
