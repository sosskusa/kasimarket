<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$current = current_user();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $township  = trim($_POST['township'] ?? '');
        $city      = trim($_POST['city'] ?? '');
        $province  = trim($_POST['province'] ?? '');
        $language  = $_POST['preferred_language'] ?? 'en';

        if (strlen($full_name) < 2) {
            $error = 'Please enter your full name.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?, phone_number = ?, township = ?, city = ?, province = ?, preferred_language = ?
                 WHERE user_id = ?'
            );
            $stmt->execute([$full_name, $phone, $township, $city, $province, $language, $current['user_id']]);
            $success = 'Profile updated successfully.';
            // Refresh current user
            $current = $pdo->query('SELECT * FROM users WHERE user_id = ' . (int)$current['user_id'])->fetch();
        }
    }
}

$page_title = 'My profile';
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <div class="flex-between mb-2">
            <h1>My profile</h1>
            <span class="badge badge-<?= e($current['role']) ?>"><?= e($current['role']) ?></span>
        </div>
        <p class="sub">Update your contact details, location, and language preference.</p>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success auto-dismiss"><?= e($success) ?></div><?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/profile.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label>Email (cannot be changed)</label>
                <input class="form-control" type="email" value="<?= e($current['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="full_name">Full name</label>
                <input class="form-control" type="text" id="full_name" name="full_name"
                       value="<?= e($current['full_name']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input class="form-control" type="tel" id="phone" name="phone"
                           value="<?= e($current['phone_number']) ?>">
                    <div class="form-help">
                        <?= $current['phone_verified'] ? '✓ Verified' : 'Not verified' ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="preferred_language">Preferred language</label>
                    <select class="form-control" id="preferred_language" name="preferred_language">
                        <option value="en" <?= $current['preferred_language'] === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="zu" <?= $current['preferred_language'] === 'zu' ? 'selected' : '' ?>>isiZulu</option>
                        <option value="xh" <?= $current['preferred_language'] === 'xh' ? 'selected' : '' ?>>isiXhosa</option>
                        <option value="st" <?= $current['preferred_language'] === 'st' ? 'selected' : '' ?>>Sesotho</option>
                        <option value="af" <?= $current['preferred_language'] === 'af' ? 'selected' : '' ?>>Afrikaans</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="township">Township / Suburb</label>
                    <input class="form-control" type="text" id="township" name="township"
                           value="<?= e($current['township']) ?>">
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input class="form-control" type="text" id="city" name="city"
                           value="<?= e($current['city']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="province">Province</label>
                <select class="form-control" id="province" name="province">
                    <?php foreach (['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'] as $prov): ?>
                        <option value="<?= e($prov) ?>" <?= $current['province'] === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn" type="submit">Save changes</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
