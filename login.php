<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = login_user($email, $password);
        if ($user) {
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            // Role-aware landing
            if (in_array($user['role'], ['admin', 'moderator'], true)) {
                header('Location: ' . BASE_URL . '/admin/index.php');
            } else {
                header('Location: ' . BASE_URL . '/index.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Sign in';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p class="sub">Sign in to buy, sell, and message other users.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="email">Email address</label>
                <input class="form-control" type="email" id="email" name="email"
                       value="<?= e($email) ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>

            <button class="btn btn-block" type="submit">Sign in</button>

            <p class="text-center mt-2 text-muted" style="font-size: 0.9rem;">
                No account? <a href="<?= BASE_URL ?>/register.php">Create one</a>
            </p>
        </form>

        <details class="mt-3" style="font-size: 0.85rem; color: var(--muted);">
            <summary style="cursor: pointer;">Demo accounts (for testing)</summary>
            <ul style="margin-top: 8px; padding-left: 18px;">
                <li><strong>admin@kasimarket.co.za</strong> — admin</li>
                <li><strong>moderator@kasimarket.co.za</strong> — moderator</li>
                <li><strong>sipho@example.com</strong> — seller</li>
                <li><strong>busi@example.com</strong> — buyer</li>
                <li>Password for all: <code>password123</code></li>
            </ul>
        </details>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
