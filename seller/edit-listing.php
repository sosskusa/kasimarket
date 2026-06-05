<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$current = current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

// RBAC: only the seller (or an admin) may edit
if (!$product || ($product['seller_id'] != $current['user_id'] && $current['role'] !== 'admin')) {
    set_flash('error', 'Listing not found or you do not have permission.');
    header('Location: ' . BASE_URL . '/seller/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $title  = trim($_POST['title'] ?? '');
    $desc   = $_POST['description'] ?? '';
    $price  = (float)($_POST['price'] ?? 0);
    $qty    = max(0, (int)($_POST['quantity'] ?? 0));
    $cat    = (int)($_POST['category_id'] ?? 0);
    $cond   = $_POST['condition_status'] ?? 'good';
    $loc    = trim($_POST['location'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (strlen($title) < 4 || $price <= 0) {
        $error = 'Please complete all required fields correctly.';
    } else {
        $pdo->prepare(
            'UPDATE products
             SET title = ?, description = ?, price = ?, quantity = ?, category_id = ?,
                 condition_status = ?, location = ?, status = ?
             WHERE product_id = ?'
        )->execute([$title, $desc, $price, $qty, $cat, $cond, $loc, $status, $id]);

        set_flash('success', 'Listing updated.');
        header('Location: ' . BASE_URL . '/seller/dashboard.php');
        exit;
    }
    // Refresh
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

$categories = $pdo->query('SELECT * FROM categories WHERE is_active = TRUE ORDER BY parent_id IS NULL DESC, name')->fetchAll();
$page_title = 'Edit listing';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h1>Edit listing</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/seller/edit-listing.php?id=<?= (int)$id ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="title">Title</label>
                <input class="form-control" type="text" id="title" name="title" value="<?= e($product['title']) ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description"><?= e($product['description']) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Price (ZAR)</label>
                    <input class="form-control" type="number" name="price" value="<?= e($product['price']) ?>" min="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input class="form-control" type="number" name="quantity" value="<?= (int)$product['quantity'] ?>" min="0">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select class="form-control" name="category_id">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= $product['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Condition</label>
                    <select class="form-control" name="condition_status">
                        <?php foreach (['new','like_new','good','fair'] as $c): ?>
                            <option value="<?= $c ?>" <?= $product['condition_status'] === $c ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$c)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Location</label>
                    <input class="form-control" type="text" name="location" value="<?= e($product['location']) ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select class="form-control" name="status">
                        <?php foreach (['active','sold','removed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $product['status'] === $s ? 'selected' : '' ?>><?= ucwords($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button class="btn" type="submit">Save changes</button>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/dashboard.php">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
