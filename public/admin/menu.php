<?php
/**
 * Food Menu Management
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$catalogError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('menu.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_category') {
        $catName = strtoupper(trim((string) ($_POST['category_name'] ?? '')));
        $catDesc = trim((string) ($_POST['category_description'] ?? ''));

        if ($catName === '' || mb_strlen($catName) > 80) {
            $catalogError = 'Category name is required (max 80 characters).';
        } else {
            $check = $pdo->prepare('SELECT category_id FROM food_categories WHERE name = :name LIMIT 1');
            $check->execute([':name' => $catName]);
            if ($check->fetch()) {
                $catalogError = 'That food category already exists.';
            } else {
                $orderStmt = $pdo->query('SELECT COALESCE(MAX(display_order), 0) + 1 AS next_order FROM food_categories');
                $nextOrder = (int) $orderStmt->fetch()['next_order'];

                $ins = $pdo->prepare(
                    'INSERT INTO food_categories (name, description, display_order, is_active) VALUES (:name, :desc, :ord, 1)'
                );
                $ins->execute([
                    ':name' => $catName,
                    ':desc' => $catDesc !== '' ? $catDesc : null,
                    ':ord' => $nextOrder,
                ]);
                set_flash('success', "Category '{$catName}' added.");
                redirect('menu.php');
            }
        }
    } elseif ($action === 'add_food_item') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $dishName = trim((string) ($_POST['dish_name'] ?? ''));
        $dishDesc = trim((string) ($_POST['dish_description'] ?? ''));

        if ($catId <= 0 || $dishName === '' || mb_strlen($dishName) > 140) {
            $catalogError = 'Please select a category and enter a dish name.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO food_items (category_id, name, description, is_available) VALUES (:cat_id, :name, :desc, 1)'
            );
            $ins->execute([
                ':cat_id' => $catId,
                ':name' => $dishName,
                ':desc' => $dishDesc !== '' ? $dishDesc : null,
            ]);
            set_flash('success', "Dish '{$dishName}' added.");
            redirect('menu.php');
        }
    } elseif ($action === 'toggle_food_item') {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        if ($itemId > 0) {
            $upd = $pdo->prepare('UPDATE food_items SET is_available = NOT is_available WHERE item_id = :id');
            $upd->execute([':id' => $itemId]);
            set_flash('success', 'Dish availability updated.');
        }
        redirect('menu.php');
    }
}

$categories = $pdo->query('SELECT * FROM food_categories ORDER BY display_order ASC, name ASC')->fetchAll();
$foodItems = $pdo->query(
    'SELECT fi.*, fc.name AS category_name
     FROM food_items fi
     INNER JOIN food_categories fc ON fc.category_id = fi.category_id
     ORDER BY fc.display_order ASC, fi.name ASC'
)->fetchAll();

render_admin_header('Food Menu Management', $adminUser, 'menu');
?>

<h1 class="page-heading">Food Menu Management</h1>
<p class="page-subheading">Manage CLIVES Catering food categories and available dishes.</p>

<?php if ($catalogError !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($catalogError) ?></div>
<?php endif; ?>

<div class="dashboard-grid" style="margin-bottom:1.5rem;">
  <section class="card">
    <h2 class="card-title">Add Food Category</h2>
    <form method="post" action="menu.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <div class="form-group">
        <label for="category_name" class="form-label">Category Name</label>
        <input type="text" id="category_name" name="category_name" class="form-control" placeholder="e.g., PORK, BEEF, SEAFOOD" required>
      </div>
      <div class="form-group">
        <label for="category_description" class="form-label">Description (Optional)</label>
        <input type="text" id="category_description" name="category_description" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Add Category</button>
    </form>
  </section>

  <section class="card">
    <h2 class="card-title">Add Menu Dish</h2>
    <form method="post" action="menu.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_food_item">
      <div class="form-group">
        <label for="category_id" class="form-label">Category</label>
        <select id="category_id" name="category_id" class="form-control" required>
          <option value="">-- Select Category --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="dish_name" class="form-label">Dish Name</label>
        <input type="text" id="dish_name" name="dish_name" class="form-control" required>
      </div>
      <div class="form-group">
        <label for="dish_description" class="form-label">Description (Optional)</label>
        <input type="text" id="dish_description" name="dish_description" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Add Dish</button>
    </form>
  </section>
</div>

<section class="card">
  <h2 class="card-title">Current Menu Items (<?= count($foodItems) ?>)</h2>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Category</th>
          <th>Dish Name</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($foodItems as $item): ?>
          <tr>
            <td><span class="role-badge"><?= e($item['category_name']) ?></span></td>
            <td><strong><?= e($item['name']) ?></strong></td>
            <td>
              <span class="status-pill <?= $item['is_available'] ? 'status-pill--active' : 'status-pill--inactive' ?>">
                <?= $item['is_available'] ? 'Available' : 'Hidden' ?>
              </span>
            </td>
            <td>
              <form method="post" action="menu.php" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_food_item">
                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?= $item['is_available'] ? 'Hide' : 'Show' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
