<?php
/**
 * Admin Reset Password Page
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

start_secure_session();

$pdo = get_pdo();
if (current_admin() !== null) {
    redirect('dashboard.php');
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenRecord = $token !== '' ? verify_reset_token($pdo, $token) : null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $newPassword = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $result = reset_password_with_token($pdo, $token, $newPassword, $confirmPassword);
        if ($result['success']) {
            set_flash('success', 'Your administrator password has been updated. Please sign in.');
            redirect('login.php');
        }
        $error = $result['error'];
    }
}

render_auth_header('Set New Password', 'Create a New Password', 'Choose a strong administrator password', '../');
?>

<?php if ($tokenRecord === null): ?>
  <div class="alert alert-error" role="alert">
    This password reset link is invalid, already used, or has expired.
  </div>
  <div class="auth-footer" style="border-top:none; margin-top:0; padding-top:0;">
    <a href="forgot-password.php" class="btn btn-primary btn-block">Request a New Link</a>
  </div>
<?php else: ?>
  <?php if ($error !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="reset-password.php" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <div class="form-group">
      <label for="password" class="form-label">New Password</label>
      <div class="password-wrapper">
        <input
          type="password"
          id="password"
          name="password"
          class="form-control"
          placeholder="Create a strong password"
          autocomplete="new-password"
          required
          autofocus
        >
        <button
          type="button"
          class="password-toggle"
          data-toggle-password="password"
          aria-label="Show password"
          aria-pressed="false"
        >Show</button>
      </div>
      <div class="field-hint">
        Minimum <?= PASSWORD_MIN_LENGTH ?> characters with uppercase, lowercase, number, and special character.
      </div>
    </div>

    <div class="form-group">
      <label for="confirm_password" class="form-label">Confirm New Password</label>
      <div class="password-wrapper">
        <input
          type="password"
          id="confirm_password"
          name="confirm_password"
          class="form-control"
          placeholder="Re-enter your new password"
          autocomplete="new-password"
          required
        >
        <button
          type="button"
          class="password-toggle"
          data-toggle-password="confirm_password"
          aria-label="Show confirm password"
          aria-pressed="false"
        >Show</button>
      </div>
      <div id="confirm-password-feedback" class="field-error"></div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Update Password</button>
  </form>
<?php endif; ?>

<div class="auth-footer">
  <a href="login.php">Back to Admin Login</a>
</div>

<?php render_auth_footer('../'); ?>
