<?php
require_once __DIR__ . '/../includes/auth.php';

// Tighter RBAC: only admins (not moderators) can manage users.
require_role(['admin']);

$current = current_user();
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $email     = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone_number'] ?? '');
        $role      = $_POST['role'] ?? 'buyer';
        $password  = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($full_name) < 2) {
            $error = 'Please complete all required fields. Password must be at least 8 characters.';
        } elseif (!in_array($role, ['buyer','seller','moderator','admin'], true)) {
            $error = 'Invalid role.';
        } else {
            try {
                $pdo->prepare(
                    'INSERT INTO users (email, password_hash, full_name, phone_number, role, phone_verified)
                     VALUES (?, ?, ?, ?, ?, TRUE)'
                )->execute([$email, password_hash($password, PASSWORD_DEFAULT), $full_name, $phone, $role]);
                $new_id = $pdo->lastInsertId();
                audit('user_created', 'user', $new_id, 'role=' . $role);
                set_flash('success', 'User created.');
                header('Location: ' . BASE_URL . '/admin/users.php'); exit;
            } catch (PDOException $e) {
                $error = strpos($e->getMessage(), 'Duplicate') !== false
                       ? 'A user with that email already exists.' : 'Could not create user.';
            }
        }
    }

    elseif ($action === 'update') {
        $uid = (int)$_POST['user_id'];
        $full_name = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? 'buyer';

        if ($uid === (int)$current['user_id'] && $role !== 'admin') {
            $error = 'You cannot demote your own admin account.';
        } else {
            $pdo->prepare('UPDATE users SET full_name = ?, role = ? WHERE user_id = ?')
                ->execute([$full_name, $role, $uid]);
            audit('user_updated', 'user', $uid, 'role=' . $role);
            set_flash('success', 'User updated.');
            header('Location: ' . BASE_URL . '/admin/users.php'); exit;
        }
    }

    elseif ($action === 'suspend') {
        $uid = (int)$_POST['user_id'];
        if ($uid === (int)$current['user_id']) {
            $error = 'You cannot suspend yourself.';
        } else {
            $pdo->prepare('UPDATE users SET is_suspended = NOT is_suspended WHERE user_id = ?')->execute([$uid]);
            audit('user_suspension_toggled', 'user', $uid);
            set_flash('success', 'User suspension state toggled.');
            header('Location: ' . BASE_URL . '/admin/users.php'); exit;
        }
    }

    elseif ($action === 'delete') {
        $uid = (int)$_POST['user_id'];
        if ($uid === (int)$current['user_id']) {
            $error = 'You cannot delete yourself.';
        } else {
            // Soft-delete by deactivating - we keep the row for referential integrity.
            $pdo->prepare('UPDATE users SET is_active = FALSE WHERE user_id = ?')->execute([$uid]);
            audit('user_deactivated', 'user', $uid);
            set_flash('success', 'User deactivated.');
            header('Location: ' . BASE_URL . '/admin/users.php'); exit;
        }
    }
}

// List
$users = $pdo->query(
    'SELECT * FROM users WHERE is_active = TRUE ORDER BY role, full_name'
)->fetchAll();

$page_title = 'Users & RBAC';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-header">
    <div>
        <div class="crumbs">Admin / Users</div>
        <h1>Users &amp; RBAC</h1>
    </div>
    <button class="btn btn-accent" data-open-modal="modal-create-user">+ Create user</button>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="admin-toolbar">
    <input id="table-filter" class="search-input" type="search" placeholder="Filter users by name, email, role...">
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Location</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?><?= $u['user_id'] == $current['user_id'] ? ' <span class="text-muted">(you)</span>' : '' ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['phone_number']) ?> <?= $u['phone_verified'] ? '<span class="text-muted">✓</span>' : '' ?></td>
                    <td><span class="badge badge-<?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
                    <td><?= e($u['township']) ?>, <?= e($u['city']) ?></td>
                    <td>
                        <?php if ($u['is_suspended']): ?>
                            <span class="badge badge-suspended">suspended</span>
                        <?php else: ?>
                            <span class="badge badge-active">active</span>
                        <?php endif; ?>
                    </td>
                    <td><?= pretty_date($u['created_at']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary"
                                data-open-modal="modal-edit-user"
                                data-fields='<?= e(json_encode(["user_id" => $u["user_id"], "full_name" => $u["full_name"], "role" => $u["role"]])) ?>'>
                            Edit
                        </button>

                        <form method="post" action="<?= BASE_URL ?>/admin/users.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="suspend">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <button class="btn btn-sm btn-secondary" type="submit"
                                    data-confirm="<?= $u['is_suspended'] ? 'Reactivate this user?' : 'Suspend this user?' ?>">
                                <?= $u['is_suspended'] ? 'Reactivate' : 'Suspend' ?>
                            </button>
                        </form>

                        <form method="post" action="<?= BASE_URL ?>/admin/users.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit"
                                    data-confirm="Deactivate this user? They will not be able to log in.">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Create user modal -->
<div class="modal-backdrop" id="modal-create-user">
    <div class="modal">
        <button class="close" data-close-modal>&times;</button>
        <h2>Create new user</h2>
        <form method="post" action="<?= BASE_URL ?>/admin/users.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label>Full name</label>
                <input class="form-control" name="full_name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input class="form-control" name="phone_number">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Role (RBAC)</label>
                    <select class="form-control" name="role" required>
                        <option value="buyer">Buyer</option>
                        <option value="seller">Seller</option>
                        <option value="moderator">Moderator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Initial password</label>
                    <input class="form-control" type="password" name="password" minlength="8" required>
                </div>
            </div>
            <div class="footer">
                <button class="btn btn-secondary" type="button" data-close-modal>Cancel</button>
                <button class="btn" type="submit">Create user</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit user modal -->
<div class="modal-backdrop" id="modal-edit-user">
    <div class="modal">
        <button class="close" data-close-modal>&times;</button>
        <h2>Edit user</h2>
        <form method="post" action="<?= BASE_URL ?>/admin/users.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id">

            <div class="form-group">
                <label>Full name</label>
                <input class="form-control" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select class="form-control" name="role" required>
                    <option value="buyer">Buyer</option>
                    <option value="seller">Seller</option>
                    <option value="moderator">Moderator</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="footer">
                <button class="btn btn-secondary" type="button" data-close-modal>Cancel</button>
                <button class="btn" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
