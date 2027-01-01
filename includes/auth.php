<?php
/**
 * Admin-Only Authentication, Authorization, and Password Recovery Logic
 * CLIVES Catering Management System
 *
 * Public client registration and client login are intentionally disabled.
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Populate the authenticated admin session and regenerate session ID.
 */
function establish_admin_session(array $user): void
{
    start_secure_session();
    if (PHP_SAPI !== 'cli') {
        session_regenerate_id(true);
    }

    $_SESSION['auth_user'] = [
        'user_id' => (int) $user['user_id'],
        'full_name' => (string) $user['full_name'],
        'email' => (string) $user['email'],
        'role' => 'ADMIN',
    ];

    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Return the currently authenticated admin session user, or null.
 */
function current_admin(): ?array
{
    start_secure_session();
    if (empty($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
        return null;
    }
    if (($_SESSION['auth_user']['role'] ?? '') !== 'ADMIN') {
        return null;
    }
    return $_SESSION['auth_user'];
}

/**
 * Authenticate an administrator by email and password.
 * Returns ['success' => bool, 'error' => ?string, 'user' => ?array].
 */
function attempt_admin_login(PDO $pdo, string $email, string $password, bool $remember = false): array
{
    $email = strtolower(trim($email));

    if ($email === '' || $password === '') {
        return ['success' => false, 'error' => 'Please enter both your email address and password.', 'user' => null];
    }

    if (!is_valid_email($email)) {
        return ['success' => false, 'error' => 'Please enter a valid email address.', 'user' => null];
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, email, contact_number, password, role, account_status
         FROM users
         WHERE email = :email AND role = :role
         LIMIT 1'
    );
    $stmt->execute([
        ':email' => $email,
        ':role' => 'ADMIN',
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password'])) {
        return ['success' => false, 'error' => 'Invalid administrator credentials.', 'user' => null];
    }

    if ($user['account_status'] !== 'ACTIVE') {
        $statusMsg = $user['account_status'] === 'SUSPENDED'
            ? 'This administrator account has been suspended.'
            : 'This administrator account is currently inactive.';
        return ['success' => false, 'error' => $statusMsg, 'user' => null];
    }

    if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $rehashStmt = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :user_id');
        $rehashStmt->execute([
            ':password' => $newHash,
            ':user_id' => $user['user_id'],
        ]);
    }

    establish_admin_session($user);

    if ($remember) {
        issue_remember_token($pdo, (int) $user['user_id']);
    }

    unset($user['password']);
    return ['success' => true, 'error' => null, 'user' => $user];
}

/**
 * Create a Remember Me token pair (selector:validator) and store hashed validator.
 */
function issue_remember_token(PDO $pdo, int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $validatorHash = hash('sha256', $validator);
    $expiresTimestamp = time() + (REMEMBER_ME_TTL_DAYS * 86400);
    $expiresAt = date('Y-m-d H:i:s', $expiresTimestamp);

    $stmt = $pdo->prepare(
        'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
         VALUES (:user_id, :selector, :validator_hash, :expires_at)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':selector' => $selector,
        ':validator_hash' => $validatorHash,
        ':expires_at' => $expiresAt,
    ]);

    set_remember_cookie($selector . ':' . $validator, $expiresTimestamp);
}

/**
 * Auto-authenticate an admin if a valid Remember Me cookie is present.
 */
function check_remember_me(PDO $pdo): void
{
    if (current_admin() !== null) {
        return;
    }

    if (empty($_COOKIE[REMEMBER_COOKIE_NAME]) || !is_string($_COOKIE[REMEMBER_COOKIE_NAME])) {
        return;
    }

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
    if (count($parts) !== 2) {
        set_remember_cookie('', time() - 3600);
        return;
    }

    [$selector, $validator] = $parts;
    if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
        set_remember_cookie('', time() - 3600);
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT rt.token_id, rt.user_id, rt.validator_hash, rt.expires_at,
                u.full_name, u.email, u.role, u.account_status
         FROM remember_tokens rt
         INNER JOIN users u ON u.user_id = rt.user_id
         WHERE rt.selector = :selector AND u.role = :role
         LIMIT 1'
    );
    $stmt->execute([
        ':selector' => $selector,
        ':role' => 'ADMIN',
    ]);
    $row = $stmt->fetch();

    if (!$row) {
        set_remember_cookie('', time() - 3600);
        return;
    }

    if (strtotime((string) $row['expires_at']) < time() || $row['account_status'] !== 'ACTIVE') {
        $del = $pdo->prepare('DELETE FROM remember_tokens WHERE token_id = :token_id');
        $del->execute([':token_id' => $row['token_id']]);
        set_remember_cookie('', time() - 3600);
        return;
    }

    $expectedHash = (string) $row['validator_hash'];
    $actualHash = hash('sha256', $validator);

    if (!hash_equals($expectedHash, $actualHash)) {
        $delAll = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $delAll->execute([':user_id' => $row['user_id']]);
        set_remember_cookie('', time() - 3600);
        return;
    }

    $del = $pdo->prepare('DELETE FROM remember_tokens WHERE token_id = :token_id');
    $del->execute([':token_id' => $row['token_id']]);

    establish_admin_session($row);
    issue_remember_token($pdo, (int) $row['user_id']);
}

/**
 * Require an authenticated, active ADMIN for a protected route.
 */
function require_admin(PDO $pdo, string $loginPath = 'login.php'): array
{
    check_remember_me($pdo);
    $sessionUser = current_admin();

    if ($sessionUser === null) {
        set_flash('error', 'Administrator sign-in is required to access that page.');
        redirect($loginPath);
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, email, contact_number, role, account_status, created_at
         FROM users
         WHERE user_id = :user_id AND role = :role
         LIMIT 1'
    );
    $stmt->execute([
        ':user_id' => $sessionUser['user_id'],
        ':role' => 'ADMIN',
    ]);
    $user = $stmt->fetch();

    if (!$user || $user['account_status'] !== 'ACTIVE') {
        logout_user($pdo);
        set_flash('error', 'Your administrator session is no longer valid or your account is inactive.');
        redirect($loginPath);
    }

    $_SESSION['auth_user']['full_name'] = $user['full_name'];
    $_SESSION['auth_user']['email'] = $user['email'];
    $_SESSION['auth_user']['role'] = 'ADMIN';

    return $user;
}

/**
 * Destroy session and revoke Remember Me token on logout.
 */
function logout_user(PDO $pdo): void
{
    start_secure_session();

    if (!empty($_COOKIE[REMEMBER_COOKIE_NAME]) && is_string($_COOKIE[REMEMBER_COOKIE_NAME])) {
        $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
        if (count($parts) === 2 && preg_match('/^[a-f0-9]{24}$/', $parts[0])) {
            $del = $pdo->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
            $del->execute([':selector' => $parts[0]]);
        }
        set_remember_cookie('', time() - 3600);
    }

    $_SESSION = [];

    if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Generate a time-limited password recovery token for an active admin account.
 */
function create_password_reset(PDO $pdo, string $email): ?string
{
    $email = strtolower(trim($email));
    if (!is_valid_email($email)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, account_status FROM users WHERE email = :email AND role = :role LIMIT 1'
    );
    $stmt->execute([
        ':email' => $email,
        ':role' => 'ADMIN',
    ]);
    $user = $stmt->fetch();

    if (!$user || $user['account_status'] !== 'ACTIVE') {
        return null;
    }

    $invalidate = $pdo->prepare(
        'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND used_at IS NULL'
    );
    $invalidate->execute([':user_id' => $user['user_id']]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + (RESET_TOKEN_TTL_MINUTES * 60));

    $insert = $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (:user_id, :token_hash, :expires_at)'
    );
    $insert->execute([
        ':user_id' => $user['user_id'],
        ':token_hash' => $tokenHash,
        ':expires_at' => $expiresAt,
    ]);

    return $rawToken;
}

/**
 * Verify a password reset token is valid, unused, and not expired.
 */
function verify_reset_token(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT pr.reset_id, pr.user_id, pr.expires_at, pr.used_at, u.email, u.account_status
         FROM password_resets pr
         INNER JOIN users u ON u.user_id = pr.user_id
         WHERE pr.token_hash = :token_hash AND u.role = :role
         LIMIT 1'
    );
    $stmt->execute([
        ':token_hash' => $tokenHash,
        ':role' => 'ADMIN',
    ]);
    $row = $stmt->fetch();

    if (!$row || $row['used_at'] !== null || $row['account_status'] !== 'ACTIVE') {
        return null;
    }

    if (strtotime((string) $row['expires_at']) < time()) {
        return null;
    }

    return $row;
}

/**
 * Reset an admin password using a valid recovery token.
 */
function reset_password_with_token(PDO $pdo, string $token, string $newPassword, string $confirmPassword): array
{
    $record = verify_reset_token($pdo, $token);
    if (!$record) {
        return ['success' => false, 'error' => 'This password reset link is invalid or has expired.'];
    }

    $passwordError = validate_password_strength($newPassword);
    if ($passwordError !== null) {
        return ['success' => false, 'error' => $passwordError];
    }

    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'error' => 'Password and confirmation do not match.'];
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $updUser = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :user_id');
        $updUser->execute([
            ':password' => $newHash,
            ':user_id' => $record['user_id'],
        ]);

        $updToken = $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE reset_id = :reset_id');
        $updToken->execute([':reset_id' => $record['reset_id']]);

        $delRemember = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $delRemember->execute([':user_id' => $record['user_id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['success' => true, 'error' => null];
}

/**
 * Admin-only: Create a new ADMIN account.
 */
function admin_create_admin_user(PDO $pdo, array $input): array
{
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $contactNumber = trim((string) ($input['contact_number'] ?? ''));
    $password = (string) ($input['password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        return ['success' => false, 'error' => 'Full name must be between 2 and 120 characters.'];
    }
    if (!is_valid_email($email)) {
        return ['success' => false, 'error' => 'Please enter a valid email address.'];
    }
    if (!is_valid_phone($contactNumber)) {
        return ['success' => false, 'error' => 'Please enter a valid contact number.'];
    }

    $passwordError = validate_password_strength($password);
    if ($passwordError !== null) {
        return ['success' => false, 'error' => $passwordError];
    }

    $checkStmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        return ['success' => false, 'error' => 'An administrator account with this email already exists.'];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, contact_number, password, role, account_status)
         VALUES (:full_name, :email, :contact_number, :password, :role, :account_status)'
    );
    $stmt->execute([
        ':full_name' => $fullName,
        ':email' => $email,
        ':contact_number' => $contactNumber,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
        ':role' => 'ADMIN',
        ':account_status' => 'ACTIVE',
    ]);

    return ['success' => true, 'error' => null];
}

/**
 * Admin-only: Update another admin's account_status.
 */
function admin_update_user_status(PDO $pdo, int $targetUserId, string $newStatus, int $actingAdminId): array
{
    $allowed = ['ACTIVE', 'INACTIVE', 'SUSPENDED'];
    if (!in_array($newStatus, $allowed, true)) {
        return ['success' => false, 'error' => 'Invalid account status.'];
    }

    if ($targetUserId === $actingAdminId && $newStatus !== 'ACTIVE') {
        return ['success' => false, 'error' => 'You cannot deactivate or suspend your own active admin account.'];
    }

    $stmt = $pdo->prepare('UPDATE users SET account_status = :status WHERE user_id = :user_id AND role = :role');
    $stmt->execute([
        ':status' => $newStatus,
        ':user_id' => $targetUserId,
        ':role' => 'ADMIN',
    ]);

    if ($newStatus !== 'ACTIVE') {
        $del = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $del->execute([':user_id' => $targetUserId]);
    }

    return ['success' => true, 'error' => null];
}

/**
 * Admin-only: Update own profile name and contact number.
 */
function update_own_admin_profile(PDO $pdo, int $adminId, string $fullName, string $contactNumber): array
{
    $fullName = trim($fullName);
    $contactNumber = trim($contactNumber);

    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        return ['success' => false, 'error' => 'Full name must be between 2 and 120 characters.'];
    }
    if (!is_valid_phone($contactNumber)) {
        return ['success' => false, 'error' => 'Please enter a valid contact number.'];
    }

    $stmt = $pdo->prepare(
        'UPDATE users SET full_name = :full_name, contact_number = :contact_number WHERE user_id = :id AND role = :role'
    );
    $stmt->execute([
        ':full_name' => $fullName,
        ':contact_number' => $contactNumber,
        ':id' => $adminId,
        ':role' => 'ADMIN',
    ]);

    return ['success' => true, 'error' => null];
}

/**
 * Admin-only: Change own password.
 */
function change_own_admin_password(PDO $pdo, int $adminId, string $currentPassword, string $newPassword, string $confirmPassword): array
{
    $stmt = $pdo->prepare('SELECT password FROM users WHERE user_id = :id AND role = :role LIMIT 1');
    $stmt->execute([':id' => $adminId, ':role' => 'ADMIN']);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, (string) $row['password'])) {
        return ['success' => false, 'error' => 'Your current password is incorrect.'];
    }

    $passwordError = validate_password_strength($newPassword);
    if ($passwordError !== null) {
        return ['success' => false, 'error' => $passwordError];
    }

    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'error' => 'New password and confirmation do not match.'];
    }

    $upd = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :id');
    $upd->execute([
        ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ':id' => $adminId,
    ]);

    return ['success' => true, 'error' => null];
}
