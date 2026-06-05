<?php
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Dashboard';
include __DIR__ . '/../includes/admin-header.php';

// Platform-wide stats
$users_by_role = $pdo->query(
    'SELECT role, COUNT(*) AS n FROM users WHERE is_active = TRUE GROUP BY role'
)->fetchAll(PDO::FETCH_KEY_PAIR);

$pending_reports = (int)$pdo->query('SELECT COUNT(*) FROM reports WHERE status = "pending"')->fetchColumn();
$total_listings  = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE status = "active"')->fetchColumn();
$total_orders    = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$gmv             = (float)$pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status IN ("paid","shipped","delivered")')->fetchColumn();

// Recent activity from the audit log
$recent_activity = $pdo->query(
    'SELECT a.*, u.full_name
     FROM audit_logs a
     JOIN users u ON u.user_id = a.user_id
     ORDER BY a.created_at DESC LIMIT 10'
)->fetchAll();
?>

<div class="admin-header">
    <div>
        <div class="crumbs">Admin overview</div>
        <h1>Welcome, <?= e($current['full_name']) ?></h1>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="label">Buyers</div>
        <div class="value"><?= (int)($users_by_role['buyer'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Sellers</div>
        <div class="value"><?= (int)($users_by_role['seller'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Staff</div>
        <div class="value"><?= (int)(($users_by_role['moderator'] ?? 0) + ($users_by_role['admin'] ?? 0)) ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Pending reports</div>
        <div class="value" style="color: var(--danger);"><?= $pending_reports ?></div>
        <?php if ($pending_reports): ?>
            <div class="delta"><a href="<?= BASE_URL ?>/admin/reports.php">Review now →</a></div>
        <?php endif; ?>
    </div>
    <div class="stat-card">
        <div class="label">Active listings</div>
        <div class="value"><?= $total_listings ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Total orders</div>
        <div class="value"><?= $total_orders ?></div>
    </div>
    <div class="stat-card">
        <div class="label">GMV</div>
        <div class="value"><?= money($gmv) ?></div>
    </div>
    <div class="stat-card">
        <div class="label">Your role</div>
        <div class="value"><span class="badge badge-<?= e($current['role']) ?>"><?= e($current['role']) ?></span></div>
    </div>
</div>

<h3 class="mb-2">Recent staff activity</h3>
<?php if (empty($recent_activity)): ?>
    <div class="alert alert-info">No staff activity recorded yet. Actions you take here will appear in the audit log.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Who</th><th>Action</th><th>Target</th><th>When</th></tr></thead>
            <tbody>
                <?php foreach ($recent_activity as $a): ?>
                    <tr>
                        <td><?= e($a['full_name']) ?></td>
                        <td><?= e($a['action']) ?></td>
                        <td><?= e($a['entity_type']) ?> #<?= (int)$a['entity_id'] ?></td>
                        <td><?= pretty_date($a['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
