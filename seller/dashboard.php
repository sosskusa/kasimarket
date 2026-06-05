<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$current = current_user();

// Listings owned by this seller
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name,
            (SELECT COUNT(*) FROM orders WHERE product_id = p.product_id AND status IN ("paid","shipped","delivered")) AS sold_count
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.seller_id = ?
     ORDER BY p.created_at DESC'
);
$stmt->execute([$current['user_id']]);
$listings = $stmt->fetchAll();

// Aggregate stats
$stats = $pdo->prepare(
    'SELECT
       (SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = "active")         AS active_listings,
       (SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = "sold")           AS sold_listings,
       (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE seller_id = ? AND status IN ("paid","shipped","delivered")) AS revenue,
       (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = FALSE)         AS unread_messages'
);
$stats->execute([$current['user_id'], $current['user_id'], $current['user_id'], $current['user_id']]);
$s = $stats->fetch();

$page_title = 'Seller dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="container section">
    <div class="section-title">
        <h2>Seller dashboard</h2>
        <a href="<?= BASE_URL ?>/seller/create-listing.php" class="btn btn-accent">+ New listing</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="label">Active listings</div>
            <div class="value"><?= (int)$s['active_listings'] ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Sold</div>
            <div class="value"><?= (int)$s['sold_listings'] ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Total revenue</div>
            <div class="value"><?= money($s['revenue']) ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Unread messages</div>
            <div class="value"><?= (int)$s['unread_messages'] ?></div>
            <div class="delta"><a href="<?= BASE_URL ?>/messages.php">View inbox →</a></div>
        </div>
    </div>

    <h3 class="mb-2">Your listings</h3>

    <?php if (empty($listings)): ?>
        <div class="alert alert-info">
            You haven't listed anything yet. <a href="<?= BASE_URL ?>/seller/create-listing.php">Create your first listing</a>.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th>Sold</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listings as $l): ?>
                        <tr>
                            <td><a href="<?= BASE_URL ?>/product.php?id=<?= (int)$l['product_id'] ?>"><?= e($l['title']) ?></a></td>
                            <td><?= e($l['category_name']) ?></td>
                            <td><?= money($l['price']) ?></td>
                            <td><span class="badge badge-<?= e($l['status']) ?>"><?= e($l['status']) ?></span></td>
                            <td><?= (int)$l['view_count'] ?></td>
                            <td><?= (int)$l['sold_count'] ?></td>
                            <td>
                                <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/seller/edit-listing.php?id=<?= (int)$l['product_id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/seller/delete-listing.php?id=<?= (int)$l['product_id'] ?>"
                                   data-confirm="Delete this listing? This cannot be undone.">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
