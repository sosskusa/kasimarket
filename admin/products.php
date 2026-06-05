<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['moderator', 'admin']);

$current = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $pid = (int)$_POST['product_id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'remove') {
        $pdo->prepare('UPDATE products SET status = "removed" WHERE product_id = ?')->execute([$pid]);
        audit('listing_removed', 'product', $pid);
        set_flash('success', 'Listing removed.');
    }
    elseif ($action === 'reinstate') {
        $pdo->prepare('UPDATE products SET status = "active" WHERE product_id = ?')->execute([$pid]);
        audit('listing_reinstated', 'product', $pid);
        set_flash('success', 'Listing reinstated.');
    }

    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

$filter = $_GET['status'] ?? 'all';
$where = $filter === 'all' ? '' : 'WHERE p.status = ' . $pdo->quote($filter);

$products = $pdo->query(
    "SELECT p.*, u.full_name AS seller_name, c.name AS category_name,
            (SELECT COUNT(*) FROM reports WHERE reported_product_id = p.product_id AND status = 'pending') AS pending_reports
     FROM products p
     JOIN users u ON u.user_id = p.seller_id
     JOIN categories c ON c.category_id = p.category_id
     $where
     ORDER BY p.created_at DESC
     LIMIT 200"
)->fetchAll();

$page_title = 'All listings';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-header">
    <div>
        <div class="crumbs">Moderation / All listings</div>
        <h1>All listings</h1>
    </div>
</div>

<div class="admin-toolbar">
    <input id="table-filter" class="search-input" type="search" placeholder="Filter by title, seller, category...">
    <div>
        <a class="btn btn-sm <?= $filter === 'all' ? '' : 'btn-secondary' ?>" href="?status=all">All</a>
        <a class="btn btn-sm <?= $filter === 'active' ? '' : 'btn-secondary' ?>" href="?status=active">Active</a>
        <a class="btn btn-sm <?= $filter === 'sold' ? '' : 'btn-secondary' ?>" href="?status=sold">Sold</a>
        <a class="btn btn-sm <?= $filter === 'removed' ? '' : 'btn-secondary' ?>" href="?status=removed">Removed</a>
    </div>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>Title</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Reports</th><th>Listed</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['product_id'] ?>"><?= e($p['title']) ?></a></td>
                    <td><?= e($p['seller_name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= money($p['price']) ?></td>
                    <td><span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                    <td>
                        <?php if ($p['pending_reports'] > 0): ?>
                            <span class="badge badge-pending"><?= (int)$p['pending_reports'] ?></span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td><?= pretty_date($p['created_at']) ?></td>
                    <td>
                        <?php if ($p['status'] === 'active'): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button class="btn btn-sm btn-danger" data-confirm="Remove this listing?">Remove</button>
                            </form>
                        <?php elseif ($p['status'] === 'removed'): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                <input type="hidden" name="action" value="reinstate">
                                <button class="btn btn-sm btn-secondary">Reinstate</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
