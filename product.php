<?php
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT p.*, u.full_name AS seller_name, u.email AS seller_email,
            u.phone_number AS seller_phone, u.township AS seller_town,
            u.city AS seller_city, u.user_id AS seller_id,
            c.name AS category_name,
            (SELECT AVG(rating) FROM reviews WHERE reviewee_id = u.user_id) AS seller_rating
     FROM products p
     JOIN users u ON u.user_id = p.seller_id
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.product_id = ? AND p.status = "active"
     LIMIT 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $page_title = 'Listing not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="alert alert-error">Listing not found or no longer available.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Bump the view counter (best-effort, ignore failures)
$pdo->prepare('UPDATE products SET view_count = view_count + 1 WHERE product_id = ?')->execute([$id]);

// Fetch primary image
$img = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = ? AND is_primary = TRUE LIMIT 1');
$img->execute([$id]);
$image = $img->fetchColumn();

$current = current_user();
$is_own_listing = $current && $current['user_id'] == $product['seller_id'];

$page_title = $product['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <p class="text-muted" style="font-size: 0.85rem;">
        <a href="<?= BASE_URL ?>/index.php">Home</a> ›
        <a href="<?= BASE_URL ?>/search.php?category=<?= e($product['category_name']) ?>"><?= e($product['category_name']) ?></a>
    </p>

    <div class="product-detail">
        <div class="gallery">
            <?php if ($image): ?>
                <img src="<?= BASE_URL ?>/<?= e($image) ?>" alt="<?= e($product['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <div class="product-thumb-placeholder">No photo provided by seller</div>
            <?php endif; ?>
        </div>

        <div class="info">
            <h1><?= e($product['title']) ?></h1>
            <div class="text-muted" style="font-size: 0.9rem;">
                <?= e($product['category_name']) ?> &middot; <?= e(ucfirst(str_replace('_', ' ', $product['condition_status']))) ?>
            </div>

            <div class="price"><?= money($product['price']) ?></div>

            <div class="description"><?= nl2br(e($product['description'])) ?></div>

            <div class="seller-info">
                <strong>Seller</strong>
                <?= e($product['seller_name']) ?>
                <?php if ($product['seller_rating']): ?>
                    &middot; ⭐ <?= number_format($product['seller_rating'], 1) ?>/5
                <?php endif; ?>
                <div class="text-muted" style="font-size: 0.85rem; margin-top: 4px;">
                    📍 <?= e($product['seller_town']) ?>, <?= e($product['seller_city']) ?>
                </div>
            </div>

            <div class="actions">
                <?php if ($is_own_listing): ?>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/edit-listing.php?id=<?= (int)$product['product_id'] ?>">Edit listing</a>
                <?php elseif ($current): ?>
                    <a class="btn" href="<?= BASE_URL ?>/checkout.php?product_id=<?= (int)$product['product_id'] ?>">Buy now · <?= money($product['price']) ?></a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/messages.php?to=<?= (int)$product['seller_id'] ?>&product=<?= (int)$product['product_id'] ?>">💬 Message seller</a>
                <?php else: ?>
                    <a class="btn" href="<?= BASE_URL ?>/login.php">Sign in to buy</a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/register.php">Create account</a>
                <?php endif; ?>
            </div>

            <?php if ($current && !$is_own_listing): ?>
                <form method="post" action="<?= BASE_URL ?>/report.php" style="margin-top: 16px; font-size: 0.85rem;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                    <details>
                        <summary style="cursor:pointer; color: var(--muted);">🚩 Report this listing</summary>
                        <select name="reason" class="form-control mt-1" required>
                            <option value="">Choose a reason...</option>
                            <option value="spam">Spam</option>
                            <option value="fraud">Looks like fraud</option>
                            <option value="inappropriate">Inappropriate content</option>
                            <option value="counterfeit">Counterfeit / fake</option>
                            <option value="other">Other</option>
                        </select>
                        <textarea class="form-control mt-1" name="description" placeholder="Tell us more (optional)"></textarea>
                        <button class="btn btn-secondary btn-sm mt-1" type="submit">Submit report</button>
                    </details>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
