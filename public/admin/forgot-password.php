<?php
/**
 * Admin Forgot Password Page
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

$error = null;
$submittedMessage = null;
$localResetLink = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($email === '' || !is_valid_email($email)) {
        $error = 'Please enter a valid administrator email address.';
    } else {
        $token = create_password_reset($pdo, $email);
        $submittedMessage = 'If an active administrator account matches that email, a password recovery link has been generated (valid for ' . RESET_TOKEN_TTL_MINUTES . ' minutes).';

        if ($token !== null && APP_ENV === 'local') {
            $localResetLink = 'reset-password.php?token=' . urlencode($token);
        }
    }
}

render_auth_header('Admin Password Recovery', 'Reset Admin Password', 'Enter your administrator email address', '../');
?>

<?php if ($error !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($submittedMessage !== null): ?>
  <div class="alert alert-success" role="status"><?= e($submittedMessage) ?></div>
  <?php if ($localResetLink !== null): ?>
    <div class="alert alert-info" role="note">
      <strong>Local Development Notice:</strong> Mail delivery is disabled in local mode.
      <a href="<?= e($localResetLink) ?>">Open password reset link</a>
    </div>
  <?php endif; ?>
<?php endif; ?>

<form method="post" action="forgot-password.php" novalidate>
  <?= csrf_field() ?>

  <div class="form-group">
    <label for="email" class="form-label">Administrator Email Address</label>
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

  <button type="submit" class="btn btn-primary btn-block">Send Recovery Link</button>
</form>

<div class="auth-footer">
  <a href="login.php">Back to Admin Login</a>
</div>

<?php render_auth_footer('../'); ?>
