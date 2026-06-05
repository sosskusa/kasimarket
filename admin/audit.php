<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);  // admin only

$logs = $pdo->query(
    'SELECT a.*, u.full_name, u.role
     FROM audit_logs a
     JOIN users u ON u.user_id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT 200'
)->fetchAll();

$page_title = 'Audit log';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-header">
    <div>
        <div class="crumbs">System / Audit log</div>
        <h1>Audit log</h1>
    </div>
</div>

<p class="text-muted mb-2" style="font-size: 0.9rem;">
    All sensitive staff actions are recorded here automatically. Showing the most recent 200 entries.
</p>

<div class="admin-toolbar">
    <input id="table-filter" class="search-input" type="search" placeholder="Filter by user, action, entity...">
</div>

<?php if (empty($logs)): ?>
    <div class="alert alert-info">No audit entries yet.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>When</th><th>Who</th><th>Role</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= pretty_date($l['created_at']) ?></td>
                        <td><?= e($l['full_name']) ?></td>
                        <td><span class="badge badge-<?= e($l['role']) ?>"><?= e($l['role']) ?></span></td>
                        <td><code><?= e($l['action']) ?></code></td>
                        <td><?= e($l['entity_type']) ?> #<?= (int)$l['entity_id'] ?></td>
                        <td><?= e($l['details'] ?: '—') ?></td>
                        <td style="font-family: monospace; font-size: 0.85rem;"><?= e($l['ip_address'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
