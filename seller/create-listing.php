<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$current = current_user();

$error = '';
$form = [
    'title' => '', 'description' => '', 'price' => '', 'category_id' => '',
    'condition_status' => 'good', 'quantity' => 1, 'location' => $current['township'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission.';
    } else {
        $form = array_merge($form, $_POST);
        $title = trim($form['title']);
        $price = (float)$form['price'];
        $qty   = (int)$form['quantity'];

        if (strlen($title) < 4)          $error = 'Title is too short.';
        elseif ($price <= 0)             $error = 'Price must be greater than zero.';
        elseif ($qty < 1)                $error = 'Quantity must be at least 1.';
        elseif (!$form['category_id'])   $error = 'Please choose a category.';

        if (!$error) {
            // If this is the user's first listing, promote them to seller role.
            if ($current['role'] === 'buyer') {
                $pdo->prepare('UPDATE users SET role = "seller" WHERE user_id = ?')
                    ->execute([$current['user_id']]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (seller_id, category_id, title, description, price, condition_status, quantity, location, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "active")'
            );
            $stmt->execute([
                $current['user_id'], (int)$form['category_id'], $title, $form['description'],
                $price, $form['condition_status'], $qty, $form['location']
            ]);
            $product_id = $pdo->lastInsertId();

            // Handle image upload (optional)
            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $filename = 'p' . $product_id . '_' . time() . '.' . $ext;
                    $dest = __DIR__ . '/../assets/uploads/' . $filename;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                        $pdo->prepare(
                            'INSERT INTO product_images (product_id, image_url, is_primary, display_order)
                             VALUES (?, ?, TRUE, 0)'
                        )->execute([$product_id, 'assets/uploads/' . $filename]);
                    }
                }
            }

            set_flash('success', 'Listing created!');
            header('Location: ' . BASE_URL . '/seller/dashboard.php');
            exit;
        }
    }
}

$categories = $pdo->query('SELECT * FROM categories WHERE is_active = TRUE ORDER BY parent_id IS NULL DESC, name')->fetchAll();

$page_title = 'New listing';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h1>List a new item</h1>
        <p class="sub">Share clear photos and a fair price for the best response.</p>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/seller/create-listing.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="title">Listing title</label>
                <input class="form-control" type="text" id="title" name="title"
                       value="<?= e($form['title']) ?>" required maxlength="200">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description"
                          placeholder="Condition, age, reason for selling, what's included..."><?= e($form['description']) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Price (ZAR)</label>
                    <input class="form-control" type="number" id="price" name="price"
                           value="<?= e($form['price']) ?>" min="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input class="form-control" type="number" id="quantity" name="quantity"
                           value="<?= (int)$form['quantity'] ?>" min="1" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select class="form-control" id="category_id" name="category_id" required>
                        <option value="">Choose a category...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>"
                                    <?= $form['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="condition_status">Condition</label>
                    <select class="form-control" id="condition_status" name="condition_status">
                        <option value="new"      <?= $form['condition_status'] === 'new' ? 'selected' : '' ?>>New</option>
                        <option value="like_new" <?= $form['condition_status'] === 'like_new' ? 'selected' : '' ?>>Like new</option>
                        <option value="good"     <?= $form['condition_status'] === 'good' ? 'selected' : '' ?>>Good</option>
                        <option value="fair"     <?= $form['condition_status'] === 'fair' ? 'selected' : '' ?>>Fair</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input class="form-control" type="text" id="location" name="location"
                       value="<?= e($form['location']) ?>" placeholder="Township / Suburb">
            </div>

            <div class="form-group">
                <label for="image">Primary photo (optional)</label>
                <input class="form-control" type="file" id="image" name="image" accept="image/*" data-preview="image-preview">
                <div id="image-preview" style="margin-top: 8px; max-width: 280px;"></div>
            </div>

            <button class="btn btn-block" type="submit">Publish listing</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
