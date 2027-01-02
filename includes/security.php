<?php
/**
 * Security, Session, CSRF, Validation, and Escaping Helpers
 * CLIVES Catering – Authentication System
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

/**
 * Start a hardened PHP session if not already active.
 */
function start_secure_session(): void
{
    if (PHP_SAPI === 'cli') {
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    if (USE_DB_SESSIONS) {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/session_db.php';
        try {
            session_set_save_handler(new MysqlSessionHandler(get_pdo()), true);
        } catch (Throwable $e) {
            // Fallback to default file handler if DB is unavailable
        }
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('CLIVES_SESSID');
    session_start();
}

/**
 * Escape output for safe HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or retrieve the per-session CSRF token.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify a submitted CSRF token using constant-time comparison.
 */
function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Store a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function get_flash(): ?array
{
    start_secure_session();
    if (empty($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

/**
 * Validate email format.
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 190;
}

/**
 * Validate contact number (digits, spaces, +, -, parentheses; 7 to 20 digits).
 */
function is_valid_phone(string $phone): bool
{
    if (!preg_match('/^[0-9+\-\s()]{7,30}$/', $phone)) {
        return false;
    }
    $digitsOnly = preg_replace('/\D/', '', $phone);
    $len = strlen($digitsOnly);
    return $len >= 7 && $len <= 15;
}

/**
 * Enforce password security requirements.
 * Returns null if valid, or a clear error message if invalid.
 */
function validate_password_strength(string $password): ?string
{
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must include at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must include at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must include at least one special character.';
    }
    return null;
}

/**
 * Redirect to a relative or absolute path and exit.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Set or clear the Remember Me cookie securely.
 */
function set_remember_cookie(string $value, int $expiresTimestamp): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    setcookie(REMEMBER_COOKIE_NAME, $value, [
        'expires' => $expiresTimestamp,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
