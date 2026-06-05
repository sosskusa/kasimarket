<?php
/**
 * KasiMarket - Authentication & RBAC Helpers
 * --------------------------------------------------------------
 * Centralised functions for login, registration, session
 * management, and role-based access control. Every page that
 * needs auth should `require_once __DIR__ . '/includes/auth.php';`
 * --------------------------------------------------------------
 */

require_once __DIR__ . '/../config/db.php';

// ------- Session bootstrapping ----------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // Security-sensitive session settings
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// ------- CSRF protection ----------------------------------------

/**
 * Returns a CSRF token, generating one if absent.
 * Embed in forms as a hidden input.
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token against the session token.
 * Always use on POST endpoints.
 */
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ------- Auth helpers -------------------------------------------

/**
 * Returns the currently logged-in user's row, or null.
 * Caches the lookup per request.
 */
function current_user() {
    global $pdo;
    static $cached = false;
    static $user   = null;

    if ($cached) return $user;
    $cached = true;

    if (empty($_SESSION['user_id'])) return null;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;

    // If the account has been suspended mid-session, force logout.
    if ($user && ($user['is_suspended'] || !$user['is_active'])) {
        logout_user();
        return null;
    }
    return $user;
}

function is_logged_in() {
    return current_user() !== null;
}

/**
 * Redirects unauthenticated users to login.
 */
function require_login($redirect = '/login.php') {
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * RBAC enforcement.
 * Pass an array of allowed role names. Anyone outside the list
 * gets a 403 page. This is the function that protects all
 * /admin/ and /seller/ routes.
 *
 *   require_role(['admin']);
 *   require_role(['admin', 'moderator']);
 *   require_role(['seller', 'admin']);
 */
function require_role(array $allowed_roles) {
    require_login();
    $user = current_user();
    if (!in_array($user['role'], $allowed_roles, true)) {
        http_response_code(403);
        echo '<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>';
        echo '<p><a href="<?= BASE_URL ?>/index.php">Go back home</a></p>';
        exit;
    }
}

/**
 * Convenience helpers for role checks in views.
 */
function user_has_role(...$roles) {
    $user = current_user();
    return $user && in_array($user['role'], $roles, true);
}

// ------- Login / Register / Logout ------------------------------

/**
 * Attempts to authenticate a user. Returns the user row on
 * success or false on failure.
 */
function login_user($email, $password) {
    global $pdo;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = TRUE AND is_suspended = FALSE LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    // Successful login: regenerate session id, store user id,
    // update last_login timestamp.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['user_id'];

    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')
        ->execute([$user['user_id']]);

    return $user;
}

/**
 * Creates a new user account. Returns the new user_id, or an
 * error string starting with "ERROR:".
 */
function register_user($email, $password, $full_name, $phone, $township, $city, $province) {
    global $pdo;

    // Basic validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'ERROR: Invalid email address.';
    if (strlen($password) < 8)                      return 'ERROR: Password must be at least 8 characters.';
    if (strlen(trim($full_name)) < 2)               return 'ERROR: Please enter your full name.';

    // Duplicate email check
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) return 'ERROR: An account with this email already exists.';

    // Create user (default role: buyer)
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (email, password_hash, full_name, phone_number, township, city, province, role)
         VALUES (?, ?, ?, ?, ?, ?, ?, "buyer")'
    );
    $stmt->execute([$email, $hash, $full_name, $phone, $township, $city, $province]);
    return $pdo->lastInsertId();
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'],
                  $params['secure'], $params['httponly']);
    }
    session_destroy();
}

// ------- Audit logging ------------------------------------------

/**
 * Records a moderator/admin action in the audit log.
 * Used by all sensitive admin operations (role changes,
 * suspensions, listing removals, etc.).
 */
function audit($action, $entity_type, $entity_id, $details = null) {
    global $pdo;
    $user = current_user();
    if (!$user) return;

    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user['user_id'], $action, $entity_type, $entity_id, $details,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

// ------- Small view helpers -------------------------------------

/** HTML-escape output (alias for htmlspecialchars). */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Format a price as ZAR. */
function money($amount) {
    return CURRENCY_SYMBOL . number_format((float)$amount, 2);
}

/** Format a database timestamp nicely. */
function pretty_date($ts) {
    if (!$ts) return '';
    return date('j M Y, H:i', strtotime($ts));
}

/** Flash messages (one-shot session notices). */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash() {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}
