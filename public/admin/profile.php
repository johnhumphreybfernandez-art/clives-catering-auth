<?php
/**
 * Administrator Profile & Access Management
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$profileError = null;
$passwordError = null;
$adminCreateError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('profile.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $res = update_own_admin_profile(
            $pdo,
            (int) $adminUser['user_id'],
            (string) ($_POST['full_name'] ?? ''),
            (string) ($_POST['contact_number'] ?? '')
        );
        if ($res['success']) {
            set_flash('success', 'Your administrator profile has been updated.');
            redirect('profile.php');
        }
        $profileError = $res['error'];
    } elseif ($action === 'change_password') {
        $res = change_own_admin_password(
            $pdo,
            (int) $adminUser['user_id'],
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        if ($res['success']) {
            set_flash('success', 'Your password has been updated.');
            redirect('profile.php');
        }
        $passwordError = $res['error'];
    } elseif ($action === 'create_admin') {
        $res = admin_create_admin_user($pdo, $_POST);
        if ($res['success']) {
            set_flash('success', 'New administrator account created.');
            redirect('profile.php');
        }
        $adminCreateError = $res['error'];
    } elseif ($action === 'update_admin_status') {
        $res = admin_update_user_status(
            $pdo,
            (int) ($_POST['user_id'] ?? 0),
            (string) ($_POST['account_status'] ?? ''),
            (int) $adminUser['user_id']
        );
        set_flash($res['success'] ? 'success' : 'error', $res['success'] ? 'Administrator status updated.' : $res['error']);
        redirect('profile.php');
    }
}

$admins = $pdo->query(
    'SELECT user_id, full_name, email, contact_number, account_status FROM users WHERE role = "ADMIN" ORDER BY created_at DESC'
)->fetchAll();

render_admin_header('Admin Profile', $adminUser, 'profile');
?>

<h1 class="page-heading">Admin Profile &amp; Accounts</h1>
<p class="page-subheading">Manage your administrator profile, password, and team access.</p>

<div class="dashboard-grid" style="margin-bottom:1.5rem;">
  <section class="card">
    <h2 class="card-title">My Profile</h2>
    <?php if ($profileError !== null): ?>
      <div class="alert alert-error" role="alert"><?= e($profileError) ?></div>
    <?php endif; ?>
    <form method="post" action="profile.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="form-group">
        <label class="form-label" for="email_ro">Email Address</label>
        <input type="email" id="email_ro" class="form-control" value="<?= e($adminUser['email']) ?>" disabled>
      </div>
      <div class="form-group">
        <label class="form-label" for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($adminUser['full_name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="contact_number">Contact Number</label>
        <input type="tel" id="contact_number" name="contact_number" class="form-control" value="<?= e($adminUser['contact_number']) ?>" required>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Save Profile</button>
    </form>
  </section>

  <section class="card">
    <h2 class="card-title">Change Password</h2>
    <?php if ($passwordError !== null): ?>
      <div class="alert alert-error" role="alert"><?= e($passwordError) ?></div>
    <?php endif; ?>
    <form method="post" action="profile.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label" for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
    </form>
  </section>
</div>

<div class="dashboard-grid">
  <section class="card">
    <h2 class="card-title">Administrator Accounts</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Status</th>
            <th>Access</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($admins as $adm): ?>
            <tr>
              <td><?= e($adm['full_name']) ?></td>
              <td><?= e($adm['email']) ?></td>
              <td><span class="status-pill <?= $adm['account_status'] === 'ACTIVE' ? 'status-pill--active' : 'status-pill--inactive' ?>"><?= e($adm['account_status']) ?></span></td>
              <td>
                <?php if ((int) $adm['user_id'] === (int) $adminUser['user_id']): ?>
                  <span class="auth-subtitle">Current session</span>
                <?php else: ?>
                  <form method="post" action="profile.php" style="display:flex; gap:0.3rem; margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_admin_status">
                    <input type="hidden" name="user_id" value="<?= (int) $adm['user_id'] ?>">
                    <select name="account_status" class="form-control" style="padding:0.25rem 0.4rem; font-size:0.8rem; width:auto;">
                      <option value="ACTIVE" <?= $adm['account_status'] === 'ACTIVE' ? 'selected' : '' ?>>ACTIVE</option>
                      <option value="INACTIVE" <?= $adm['account_status'] === 'INACTIVE' ? 'selected' : '' ?>>INACTIVE</option>
                      <option value="SUSPENDED" <?= $adm['account_status'] === 'SUSPENDED' ? 'selected' : '' ?>>SUSPENDED</option>
                    </select>
                    <button type="submit" class="btn btn-outline btn-sm">Save</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2 class="card-title">Provision New Administrator</h2>
    <?php if ($adminCreateError !== null): ?>
      <div class="alert alert-error" role="alert"><?= e($adminCreateError) ?></div>
    <?php endif; ?>
    <form method="post" action="profile.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_admin">
      <div class="form-group">
        <label class="form-label" for="adm_name">Full Name</label>
        <input type="text" id="adm_name" name="full_name" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="adm_email">Email Address</label>
        <input type="email" id="adm_email" name="email" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="adm_contact">Contact Number</label>
        <input type="tel" id="adm_contact" name="contact_number" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="adm_pass">Password</label>
        <input type="password" id="adm_pass" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Create Administrator</button>
    </form>
  </section>
</div>

<?php render_admin_footer(); ?>
