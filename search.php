<?php
require_once __DIR__ . '/includes/auth.php';

$q        = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$page_title = $q ? 'Search: ' . $q : ($category ? ucfirst($category) : 'Browse');

// Build query dynamically
$sql = 'SELECT p.*, u.full_name AS seller_name, u.township AS seller_town, c.slug AS cat_slug,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = TRUE LIMIT 1) AS image
        FROM products p
        JOIN users u      ON u.user_id = p.seller_id
        JOIN categories c ON c.category_id = p.category_id
        WHERE p.status = "active"';
$params = [];

if ($q !== '') {
    $sql .= ' AND (p.title LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($category !== '') {
    $sql .= ' AND (c.slug = ? OR EXISTS (SELECT 1 FROM categories pc WHERE pc.category_id = c.parent_id AND pc.slug = ?))';
    $params[] = $category;
    $params[] = $category;
}

$sql .= ' ORDER BY p.created_at DESC LIMIT 60';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories WHERE parent_id IS NULL AND is_active = TRUE ORDER BY name')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<nav class="category-bar">
    <div class="container">
        <a class="cat-pill <?= $category === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/search.php?q=<?= e($q) ?>">All</a>
        <?php foreach ($categories as $cat): ?>
            <a class="cat-pill <?= $category === $cat['slug'] ? 'active' : '' ?>"
               href="<?= BASE_URL ?>/search.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
    </div>
</nav>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>
                <?php if ($q): ?>
                    Results for "<?= e($q) ?>"
                <?php elseif ($category): ?>
                    Category: <?= e(ucwords(str_replace('-', ' ', $category))) ?>
                <?php else: ?>
                    All listings
                <?php endif; ?>
                <small class="text-muted" style="font-size: 0.85rem; font-weight: 400;">(<?= count($products) ?>)</small>
            </h2>
        </div>

        <?php if (empty($products)): ?>
            <div class="alert alert-info">No listings match your search. Try a different keyword or category.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): ?>
                    <article class="product-card">
                        <a href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['product_id'] ?>">
                            <div class="product-thumb">
                                <?php if ($p['image']): ?>
                                    <img src="<?= BASE_URL ?>/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
                                <?php else: ?>
                                    <div class="product-thumb-placeholder">No photo</div>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <div class="product-title"><?= e($p['title']) ?></div>
                                <div class="product-price"><?= money($p['price']) ?></div>
                                <div class="product-meta">📍 <?= e($p['seller_town'] ?: $p['location']) ?></div>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
