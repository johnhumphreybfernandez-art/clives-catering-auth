<?php
/**
 * Admin-Only Login Page
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

start_secure_session();

$pdo = get_pdo();
check_remember_me($pdo);

if (current_admin() !== null) {
    redirect('dashboard.php');
}

$error = null;
$email = '';
$remember = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';

        $result = attempt_admin_login($pdo, $email, $password, $remember);
        if ($result['success']) {
            redirect('dashboard.php');
        }
        $error = $result['error'];
    }
}

render_auth_header('Admin Sign In', 'Administrator Login', 'Authorized CLIVES Catering personnel only', '../');
?>

<?php if ($error !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="login.php" novalidate>
  <?= csrf_field() ?>

  <div class="form-group">
    <label for="email" class="form-label">Email Address</label>
    <input
      type="email"
      id="email"
      name="email"
      class="form-control"
      value="<?= e($email) ?>"
      placeholder="admin@clivescatering.com"
      autocomplete="email"
      required
      autofocus
    >
  </div>

  <div class="form-group">
    <label for="password" class="form-label">Password</label>
    <div class="password-wrapper">
      <input
        type="password"
        id="password"
        name="password"
        class="form-control"
        placeholder="Enter your password"
        autocomplete="current-password"
        required
      >
      <button
        type="button"
        class="password-toggle"
        data-toggle-password="password"
        aria-label="Show password"
        aria-pressed="false"
      >Show</button>
    </div>
  </div>

  <div class="form-row-between">
    <label class="checkbox-label">
      <input type="checkbox" name="remember_me" value="1" <?= $remember ? 'checked' : '' ?>>
      <span>Remember me</span>
    </label>
    <a href="forgot-password.php">Forgot password?</a>
  </div>

  <button type="submit" class="btn btn-primary btn-block">Sign In</button>
</form>

<div class="auth-footer">
  <a href="../index.php">&larr; Return to Public Catering Portal</a>
</div>

<?php render_auth_footer('../'); ?>
