<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['moderator', 'admin']);  // moderators AND admins

$current = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $report_id = (int)$_POST['report_id'];
    $action    = $_POST['action'] ?? '';

    if ($action === 'dismiss') {
        $pdo->prepare('UPDATE reports SET status = "dismissed", reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ?')
            ->execute([$current['user_id'], $report_id]);
        audit('report_dismissed', 'report', $report_id);
        set_flash('success', 'Report dismissed.');
    }

    elseif ($action === 'remove_listing') {
        $stmt = $pdo->prepare('SELECT reported_product_id FROM reports WHERE report_id = ?');
        $stmt->execute([$report_id]);
        $pid = $stmt->fetchColumn();
        if ($pid) {
            $pdo->prepare('UPDATE products SET status = "removed" WHERE product_id = ?')->execute([$pid]);
            audit('listing_removed_by_mod', 'product', $pid, 'report=' . $report_id);
        }
        $pdo->prepare('UPDATE reports SET status = "action_taken", reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ?')
            ->execute([$current['user_id'], $report_id]);
        set_flash('success', 'Listing removed and report closed.');
    }

    header('Location: ' . BASE_URL . '/admin/reports.php');
    exit;
}

$reports = $pdo->query(
    'SELECT r.*,
            rep.full_name AS reporter_name,
            p.title       AS product_title,
            p.product_id  AS product_id,
            u.full_name   AS reported_user_name,
            rev.full_name AS reviewer_name
     FROM reports r
     JOIN users rep ON rep.user_id = r.reporter_id
     LEFT JOIN products p ON p.product_id = r.reported_product_id
     LEFT JOIN users u    ON u.user_id    = r.reported_user_id
     LEFT JOIN users rev  ON rev.user_id  = r.reviewed_by
     ORDER BY (r.status = "pending") DESC, r.created_at DESC'
)->fetchAll();

$page_title = 'Reports';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-header">
    <div>
        <div class="crumbs">Moderation / Reports</div>
        <h1>Report queue</h1>
    </div>
</div>

<?php if (empty($reports)): ?>
    <div class="alert alert-success">No reports right now. Great work!</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Reported</th><th>Reporter</th><th>Reason</th><th>Description</th><th>Status</th><th>When</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td>
                            <?php if ($r['product_title']): ?>
                                <a href="<?= BASE_URL ?>/product.php?id=<?= (int)$r['product_id'] ?>">📦 <?= e($r['product_title']) ?></a>
                            <?php elseif ($r['reported_user_name']): ?>
                                👤 <?= e($r['reported_user_name']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($r['reporter_name']) ?></td>
                        <td><span class="badge badge-pending"><?= e($r['reason']) ?></span></td>
                        <td><?= e($r['description'] ?: '—') ?></td>
                        <td>
                            <span class="badge badge-<?= $r['status'] === 'pending' ? 'pending' : 'active' ?>"><?= e($r['status']) ?></span>
                            <?php if ($r['reviewer_name']): ?>
                                <div class="text-muted" style="font-size: 0.8rem;">by <?= e($r['reviewer_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= pretty_date($r['created_at']) ?></td>
                        <td>
                            <?php if ($r['status'] === 'pending'): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
                                    <input type="hidden" name="action" value="dismiss">
                                    <button class="btn btn-sm btn-secondary" data-confirm="Dismiss this report?">Dismiss</button>
                                </form>
                                <?php if ($r['product_id']): ?>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
                                        <input type="hidden" name="action" value="remove_listing">
                                        <button class="btn btn-sm btn-danger" data-confirm="Remove the listing and close this report?">Remove listing</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Closed <?= pretty_date($r['reviewed_at']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
