<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);  // admin only — moderators don't manage taxonomy

$current = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name      = trim($_POST['name'] ?? '');
        $slug      = trim($_POST['slug'] ?? '');
        $parent_id = $_POST['parent_id'] ?: null;
        $icon      = trim($_POST['icon'] ?? '');

        if (strlen($name) < 2 || strlen($slug) < 2) {
            $error = 'Name and slug are required.';
        } else {
            try {
                $pdo->prepare('INSERT INTO categories (name, slug, parent_id, icon) VALUES (?, ?, ?, ?)')
                    ->execute([$name, $slug, $parent_id, $icon ?: null]);
                audit('category_created', 'category', $pdo->lastInsertId(), $name);
                set_flash('success', 'Category created.');
                header('Location: ' . BASE_URL . '/admin/categories.php'); exit;
            } catch (PDOException $e) {
                $error = 'Could not create — slug may already be in use.';
            }
        }
    }

    elseif ($action === 'update') {
        $cid = (int)$_POST['category_id'];
        $pdo->prepare('UPDATE categories SET name = ?, slug = ?, parent_id = ?, icon = ?, is_active = ? WHERE category_id = ?')
            ->execute([
                trim($_POST['name']),
                trim($_POST['slug']),
                $_POST['parent_id'] ?: null,
                trim($_POST['icon']) ?: null,
                isset($_POST['is_active']) ? 1 : 0,
                $cid
            ]);
        audit('category_updated', 'category', $cid);
        set_flash('success', 'Category updated.');
        header('Location: ' . BASE_URL . '/admin/categories.php'); exit;
    }

    elseif ($action === 'delete') {
        $cid = (int)$_POST['category_id'];
        // Deactivate rather than hard delete (referential integrity with products)
        $pdo->prepare('UPDATE categories SET is_active = FALSE WHERE category_id = ?')->execute([$cid]);
        audit('category_deactivated', 'category', $cid);
        set_flash('success', 'Category deactivated.');
        header('Location: ' . BASE_URL . '/admin/categories.php'); exit;
    }
}

$categories = $pdo->query(
    'SELECT c.*, p.name AS parent_name,
            (SELECT COUNT(*) FROM products WHERE category_id = c.category_id) AS product_count
     FROM categories c
     LEFT JOIN categories p ON p.category_id = c.parent_id
     ORDER BY (c.parent_id IS NULL) DESC, c.name'
)->fetchAll();

$parents = $pdo->query('SELECT * FROM categories WHERE parent_id IS NULL AND is_active = TRUE ORDER BY name')->fetchAll();

$page_title = 'Categories';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-header">
    <div>
        <div class="crumbs">Admin / Categories</div>
        <h1>Categories</h1>
    </div>
    <button class="btn btn-accent" data-open-modal="modal-create-category">+ New category</button>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>Name</th><th>Slug</th><th>Parent</th><th>Icon</th><th>Listings</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= $c['parent_id'] ? '— ' : '' ?><strong><?= e($c['name']) ?></strong></td>
                    <td><code><?= e($c['slug']) ?></code></td>
                    <td><?= e($c['parent_name'] ?: '—') ?></td>
                    <td><?= e($c['icon'] ?: '—') ?></td>
                    <td><?= (int)$c['product_count'] ?></td>
                    <td>
                        <?php if ($c['is_active']): ?>
                            <span class="badge badge-active">active</span>
                        <?php else: ?>
                            <span class="badge badge-suspended">inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-secondary"
                                data-open-modal="modal-edit-category"
                                data-fields='<?= e(json_encode([
                                    "category_id" => $c["category_id"],
                                    "name" => $c["name"],
                                    "slug" => $c["slug"],
                                    "parent_id" => $c["parent_id"],
                                    "icon" => $c["icon"],
                                ])) ?>'>Edit</button>
                        <?php if ($c['is_active']): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                                <button class="btn btn-sm btn-danger" data-confirm="Deactivate this category?">Deactivate</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Create modal -->
<div class="modal-backdrop" id="modal-create-category">
    <div class="modal">
        <button class="close" data-close-modal>&times;</button>
        <h2>New category</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-row">
                <div class="form-group"><label>Name</label><input class="form-control" name="name" required></div>
                <div class="form-group"><label>Slug</label><input class="form-control" name="slug" required placeholder="electronics"></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Parent (optional)</label>
                    <select class="form-control" name="parent_id">
                        <option value="">— Top level —</option>
                        <?php foreach ($parents as $p): ?>
                            <option value="<?= (int)$p['category_id'] ?>"><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Icon name</label><input class="form-control" name="icon" placeholder="phone"></div>
            </div>
            <div class="footer">
                <button class="btn btn-secondary" type="button" data-close-modal>Cancel</button>
                <button class="btn" type="submit">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit modal -->
<div class="modal-backdrop" id="modal-edit-category">
    <div class="modal">
        <button class="close" data-close-modal>&times;</button>
        <h2>Edit category</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="category_id">

            <div class="form-row">
                <div class="form-group"><label>Name</label><input class="form-control" name="name" required></div>
                <div class="form-group"><label>Slug</label><input class="form-control" name="slug" required></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Parent</label>
                    <select class="form-control" name="parent_id">
                        <option value="">— Top level —</option>
                        <?php foreach ($parents as $p): ?>
                            <option value="<?= (int)$p['category_id'] ?>"><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Icon</label><input class="form-control" name="icon"></div>
            </div>
            <label style="font-size: 0.9rem;">
                <input type="checkbox" name="is_active" value="1" checked> Active
            </label>
            <div class="footer">
                <button class="btn btn-secondary" type="button" data-close-modal>Cancel</button>
                <button class="btn" type="submit">Save</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
