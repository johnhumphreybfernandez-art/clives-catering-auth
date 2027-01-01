<?php
/**
 * Catering Packages Management
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$pkgError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('packages.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_package') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $minGuests = (int) ($_POST['min_guests'] ?? 30);
        $pricePerHead = (float) ($_POST['price_per_head'] ?? 0);
        $maxDishes = (int) ($_POST['max_dishes'] ?? 4);

        if ($name === '' || $desc === '' || $minGuests < 10 || $pricePerHead <= 0 || $maxDishes < 1) {
            $pkgError = 'Please provide valid package details, minimum guests, and price per head.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO catering_packages (name, description, min_guests, price_per_head, max_dishes, is_active)
                 VALUES (:name, :desc, :min_g, :price, :max_d, 1)'
            );
            $ins->execute([
                ':name' => $name,
                ':desc' => $desc,
                ':min_g' => $minGuests,
                ':price' => $pricePerHead,
                ':max_d' => $maxDishes,
            ]);
            set_flash('success', "Package '{$name}' created.");
            redirect('packages.php');
        }
    } elseif ($action === 'toggle_package') {
        $pkgId = (int) ($_POST['package_id'] ?? 0);
        if ($pkgId > 0) {
            $upd = $pdo->prepare('UPDATE catering_packages SET is_active = NOT is_active WHERE package_id = :id');
            $upd->execute([':id' => $pkgId]);
            set_flash('success', 'Package availability updated.');
        }
        redirect('packages.php');
    }
}

$packages = $pdo->query('SELECT * FROM catering_packages ORDER BY price_per_head ASC')->fetchAll();

render_admin_header('Catering Packages', $adminUser, 'packages');
?>

<h1 class="page-heading">Catering Packages</h1>
<p class="page-subheading">Configure catering tiers, minimum guest counts, and per-head pricing.</p>

<?php if ($pkgError !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($pkgError) ?></div>
<?php endif; ?>

<div class="dashboard-grid">
  <section class="card">
    <h2 class="card-title">Existing Packages (<?= count($packages) ?>)</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Package</th>
            <th>Price / Head</th>
            <th>Min Guests</th>
            <th>Max Dishes</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packages as $pkg): ?>
            <tr>
              <td><strong><?= e($pkg['name']) ?></strong><br><span class="auth-subtitle"><?= e($pkg['description']) ?></span></td>
              <td>&#8369;<?= number_format((float) $pkg['price_per_head'], 2) ?></td>
              <td><?= (int) $pkg['min_guests'] ?></td>
              <td><?= (int) $pkg['max_dishes'] ?></td>
              <td>
                <span class="status-pill <?= $pkg['is_active'] ? 'status-pill--active' : 'status-pill--inactive' ?>">
                  <?= $pkg['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td>
                <form method="post" action="packages.php" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_package">
                  <input type="hidden" name="package_id" value="<?= (int) $pkg['package_id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= $pkg['is_active'] ? 'Disable' : 'Enable' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2 class="card-title">Add New Package</h2>
    <form method="post" action="packages.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_package">
      <div class="form-group">
        <label for="pkg_name" class="form-label">Package Name</label>
        <input type="text" id="pkg_name" name="name" class="form-control" required>
      </div>
      <div class="form-group">
        <label for="pkg_desc" class="form-label">Description</label>
        <input type="text" id="pkg_desc" name="description" class="form-control" required>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label for="pkg_price" class="form-label">Price Per Head (&#8369;)</label>
          <input type="number" step="0.01" min="1" id="pkg_price" name="price_per_head" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="pkg_min" class="form-label">Min Guests</label>
          <input type="number" min="10" id="pkg_min" name="min_guests" class="form-control" value="30" required>
        </div>
      </div>
      <div class="form-group">
        <label for="pkg_dishes" class="form-label">Max Dishes</label>
        <input type="number" min="1" id="pkg_dishes" name="max_dishes" class="form-control" value="4" required>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Save Package</button>
    </form>
  </section>
</div>

<?php render_admin_footer(); ?>
