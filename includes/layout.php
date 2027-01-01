<?php
/**
 * Shared Layout Helpers (Public Catering Portal, Admin Auth, Admin Dashboard)
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Render the HTML head and open a centered Admin auth card layout.
 */
function render_auth_header(string $pageTitle, string $heading, string $subheading = '', string $assetPrefix = '../'): void
{
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e($assetPrefix) ?>assets/css/style.css">
</head>
<body>
  <main class="auth-page">
    <section class="auth-card" aria-labelledby="auth-heading">
      <header class="brand-header">
        <img src="<?= e($assetPrefix) ?>assets/img/clives-logo.jpg" alt="<?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?>" class="brand-logo">
        <h1 id="auth-heading" class="auth-title"><?= e($heading) ?></h1>
        <?php if ($subheading !== ''): ?>
          <p class="auth-subtitle"><?= e($subheading) ?></p>
        <?php endif; ?>
      </header>
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
    <?php
}

/**
 * Close the centered Admin auth card layout.
 */
function render_auth_footer(string $assetPrefix = '../'): void
{
    ?>
    </section>
    <footer class="page-copyright">
      &copy; <?= e(APP_FOUNDED_YEAR) ?>&ndash;<?= date('Y') ?> <?= e(APP_NAME) ?>. <?= e(APP_TAGLINE) ?>.
    </footer>
  </main>
  <script src="<?= e($assetPrefix) ?>assets/js/auth.js"></script>
</body>
</html>
    <?php
}

/**
 * Render the public guest header (no login/registration required).
 */
function render_public_header(string $pageTitle): void
{
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <header class="topbar">
      <div class="topbar-inner">
        <a href="index.php" class="topbar-brand" aria-label="<?= e(APP_NAME) ?> Home">
          <img src="assets/img/clives-logo.jpg" alt="<?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?>">
          <div class="topbar-title-group">
            <span class="topbar-brand-name"><?= e(APP_NAME) ?></span>
            <span class="topbar-brand-sub">&ldquo;<?= e(APP_TAGLINE) ?>&rdquo; &bull; Est. <?= e(APP_FOUNDED_YEAR) ?></span>
          </div>
        </a>
        <nav class="topbar-nav" aria-label="Primary Navigation">
          <a href="index.php#classification">Client Info</a>
          <a href="index.php#food-catalog">Food Catalog</a>
          <a href="index.php#packages">Packages</a>
          <a href="admin/login.php" class="btn btn-outline btn-sm">Admin Login</a>
        </nav>
      </div>
    </header>
    <main class="main-container">
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
    <?php
}

/**
 * Close the public guest shell.
 */
function render_public_footer(): void
{
    ?>
    </main>
    <footer class="page-copyright" style="padding: 1.5rem 1rem;">
      &copy; <?= e(APP_FOUNDED_YEAR) ?>&ndash;<?= date('Y') ?> <?= e(APP_NAME) ?>. &ldquo;<?= e(APP_TAGLINE) ?>&rdquo;.
    </footer>
  </div>
  <script src="assets/js/auth.js"></script>
  <script src="assets/js/booking.js"></script>
</body>
</html>
    <?php
}

/**
 * Render the Admin Sidebar + Topbar Shell for the Admin Portal.
 */
function render_admin_header(string $pageTitle, array $adminUser, string $activeNav = 'dashboard'): void
{
    $flash = get_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="admin-layout">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Administrator Navigation">
      <div class="sidebar-brand">
        <img src="../assets/img/clives-logo.jpg" alt="<?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?>">
        <div>
          <div class="sidebar-brand-name"><?= e(APP_NAME) ?></div>
          <div class="sidebar-brand-sub">&ldquo;<?= e(APP_TAGLINE) ?>&rdquo;</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <a href="dashboard.php" class="sidebar-link<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>">
          Dashboard
        </a>

        <div class="sidebar-group-label">Booking Management</div>
        <a href="bookings-government.php" class="sidebar-link sidebar-sublink<?= $activeNav === 'bookings-gov' ? ' is-active' : '' ?>">
          Government Bookings
        </a>
        <a href="bookings-nongovernment.php" class="sidebar-link sidebar-sublink<?= $activeNav === 'bookings-nongov' ? ' is-active' : '' ?>">
          Non-Government Bookings
        </a>

        <div class="sidebar-group-label">Operations</div>
        <a href="calendar.php" class="sidebar-link<?= $activeNav === 'calendar' ? ' is-active' : '' ?>">
          Event Calendar
        </a>
        <a href="menu.php" class="sidebar-link<?= $activeNav === 'menu' ? ' is-active' : '' ?>">
          Food Menu Management
        </a>
        <a href="packages.php" class="sidebar-link<?= $activeNav === 'packages' ? ' is-active' : '' ?>">
          Catering Packages
        </a>
        <a href="payments.php" class="sidebar-link<?= $activeNav === 'payments' ? ' is-active' : '' ?>">
          Payments
        </a>
        <a href="reports.php" class="sidebar-link<?= $activeNav === 'reports' ? ' is-active' : '' ?>">
          Reports
        </a>

        <div class="sidebar-group-label">Account</div>
        <a href="profile.php" class="sidebar-link<?= $activeNav === 'profile' ? ' is-active' : '' ?>">
          Admin Profile
        </a>
        <form method="post" action="logout.php" class="sidebar-logout-form">
          <?= csrf_field() ?>
          <button type="submit" class="sidebar-link sidebar-logout-btn">Logout</button>
        </form>
      </nav>
    </aside>

    <div class="admin-main-wrap">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="btn btn-outline btn-sm sidebar-toggle-btn" id="sidebar-toggle" aria-label="Toggle Menu">
            Menu
          </button>
          <span class="admin-topbar-title"><?= e($pageTitle) ?></span>
        </div>
        <div class="topbar-meta">
          <a href="../index.php" class="btn btn-outline btn-sm">Public Site</a>
          <span class="role-badge role-badge--admin">ADMIN</span>
          <span><?= e($adminUser['full_name']) ?></span>
        </div>
      </header>
      <main class="admin-content">
        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>
    <?php
}

/**
 * Close the Admin Dashboard shell.
 */
function render_admin_footer(): void
{
    ?>
      </main>
      <footer class="page-copyright" style="padding: 1.25rem 1rem;">
        &copy; <?= e(APP_FOUNDED_YEAR) ?>&ndash;<?= date('Y') ?> <?= e(APP_NAME) ?> Management System.
      </footer>
    </div>
  </div>
  <script src="../assets/js/auth.js"></script>
  <script>
    (function () {
      var toggle = document.getElementById('sidebar-toggle');
      var sidebar = document.getElementById('admin-sidebar');
      if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
          sidebar.classList.toggle('is-open');
        });
      }
    })();
  </script>
</body>
</html>
    <?php
}
