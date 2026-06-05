<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';
$form  = ['full_name' => '', 'email' => '', 'phone' => '', 'township' => '', 'city' => '', 'province' => 'Gauteng'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $form = array_merge($form, [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
            'phone'     => trim($_POST['phone'] ?? ''),
            'township'  => trim($_POST['township'] ?? ''),
            'city'      => trim($_POST['city'] ?? ''),
            'province'  => trim($_POST['province'] ?? 'Gauteng'),
        ]);
        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if ($password !== $password_confirm) {
            $error = 'Passwords do not match.';
        } else {
            $result = register_user(
                $form['email'], $password, $form['full_name'], $form['phone'],
                $form['township'], $form['city'], $form['province']
            );
            if (is_string($result) && strpos($result, 'ERROR:') === 0) {
                $error = substr($result, 7);
            } else {
                // Auto-login the new user
                login_user($form['email'], $password);
                set_flash('success', 'Welcome to KasiMarket! Your account is ready.');
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            }
        }
    }
}

$page_title = 'Create account';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 540px;">
        <h1>Create your account</h1>
        <p class="sub">Free to join. Buy or sell within minutes.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/register.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="full_name">Full name</label>
                <input class="form-control" type="text" id="full_name" name="full_name"
                       value="<?= e($form['full_name']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email"
                           value="<?= e($form['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input class="form-control" type="tel" id="phone" name="phone"
                           value="<?= e($form['phone']) ?>" placeholder="+27..." required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="township">Township / Suburb</label>
                    <input class="form-control" type="text" id="township" name="township"
                           value="<?= e($form['township']) ?>" placeholder="e.g. Soweto" required>
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input class="form-control" type="text" id="city" name="city"
                           value="<?= e($form['city']) ?>" placeholder="e.g. Johannesburg" required>
                </div>
            </div>

            <div class="form-group">
                <label for="province">Province</label>
                <select class="form-control" id="province" name="province">
                    <?php foreach (['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'] as $prov): ?>
                        <option value="<?= e($prov) ?>" <?= $form['province'] === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                    <div class="form-help">Minimum 8 characters.</div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm password</label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" required>
                </div>
            </div>

            <button class="btn btn-block" type="submit">Create account</button>

            <p class="text-center mt-2 text-muted" style="font-size: 0.9rem;">
                Already a member? <a href="<?= BASE_URL ?>/login.php">Sign in</a>
            </p>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
