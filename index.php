<?php
require_once __DIR__ . '/includes/auth.php';
$page_title = 'Buy &amp; sell in your community';

// Top-level categories for the category pill bar
$categories = $pdo->query(
    'SELECT * FROM categories WHERE parent_id IS NULL AND is_active = TRUE ORDER BY name'
)->fetchAll();

// Active listings, newest first, with primary image and seller info
$stmt = $pdo->prepare(
    'SELECT p.*, u.full_name AS seller_name, u.township AS seller_town,
            (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = TRUE LIMIT 1) AS image
     FROM products p
     JOIN users u ON u.user_id = p.seller_id
     WHERE p.status = "active"
     ORDER BY p.created_at DESC
     LIMIT 24'
);
$stmt->execute();
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Trade safely with your neighbours</h1>
        <p>Local listings from sellers across South Africa. Verified profiles, in-platform messaging, no middlemen.</p>
        <a href="<?= is_logged_in() ? '/seller/create-listing.php' : '/register.php' ?>" class="btn btn-accent">
            <?= is_logged_in() ? 'List something to sell' : 'Get started — it\'s free' ?>
        </a>
    </div>
</section>

<nav class="category-bar">
    <div class="container">
        <a class="cat-pill active" href="<?= BASE_URL ?>/index.php">All</a>
        <?php foreach ($categories as $cat): ?>
            <a class="cat-pill" href="<?= BASE_URL ?>/search.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
    </div>
</nav>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>Latest listings</h2>
            <a href="<?= BASE_URL ?>/search.php" class="text-muted">View all →</a>
        </div>

        <?php if (empty($products)): ?>
            <div class="alert alert-info">No listings yet. Be the first to list something!</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): ?>
                    <article class="product-card">
                        <a href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['product_id'] ?>">
                            <div class="product-thumb">
                                <?php if ($p['image']): ?>
                                    <img src="<?= BASE_URL ?>/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
                                <?php else: ?>
                                    <div class="product-thumb-placeholder">No photo yet</div>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <div class="product-title"><?= e($p['title']) ?></div>
                                <div class="product-price"><?= money($p['price']) ?></div>
                                <div class="product-meta">
                                    📍 <?= e($p['seller_town'] ?: $p['location']) ?>
                                    &middot; <?= e(ucfirst(str_replace('_', ' ', $p['condition_status']))) ?>
                                </div>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
