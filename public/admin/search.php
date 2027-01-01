<?php
/**
 * Admin Global Search
 * Searches bookings, clients, dishes, packages, and payments using prepared statements.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$query = trim((string) ($_GET['q'] ?? ''));
$escapedLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';

$bookings = [];
$dishes = [];
$packages = [];
$payments = [];

if ($query !== '') {
    $bStmt = $pdo->prepare(
        'SELECT b.booking_id, b.booking_code, b.client_classification, b.government_department,
                b.government_office_other, b.event_type, b.event_description_other,
                b.client_full_name, b.contact_number, b.gmail_address,
                b.event_date, b.event_venue, b.booking_status, b.payment_status
         FROM bookings b
         WHERE b.booking_code LIKE :q1
            OR b.client_full_name LIKE :q2
            OR b.government_department LIKE :q3
            OR b.government_office_other LIKE :q4
            OR b.event_type LIKE :q5
            OR b.event_description_other LIKE :q6
            OR b.event_venue LIKE :q7
            OR b.gmail_address LIKE :q8
            OR b.contact_number LIKE :q9
         ORDER BY b.created_at DESC
         LIMIT 25'
    );
    $bStmt->execute([
        ':q1' => $escapedLike, ':q2' => $escapedLike, ':q3' => $escapedLike,
        ':q4' => $escapedLike, ':q5' => $escapedLike, ':q6' => $escapedLike,
        ':q7' => $escapedLike, ':q8' => $escapedLike, ':q9' => $escapedLike,
    ]);
    $bookings = $bStmt->fetchAll();

    $dStmt = $pdo->prepare(
        'SELECT fi.item_id, fi.name, fi.is_available, fc.name AS category_name
         FROM food_items fi
         INNER JOIN food_categories fc ON fc.category_id = fi.category_id
         WHERE fi.name LIKE :q1 OR fi.description LIKE :q2 OR fc.name LIKE :q3
         ORDER BY fc.display_order ASC, fi.name ASC
         LIMIT 20'
    );
    $dStmt->execute([':q1' => $escapedLike, ':q2' => $escapedLike, ':q3' => $escapedLike]);
    $dishes = $dStmt->fetchAll();

    $pStmt = $pdo->prepare(
        'SELECT package_id, name, description, price_per_head, is_active
         FROM catering_packages
         WHERE name LIKE :q1 OR description LIKE :q2
         ORDER BY price_per_head ASC
         LIMIT 15'
    );
    $pStmt->execute([':q1' => $escapedLike, ':q2' => $escapedLike]);
    $packages = $pStmt->fetchAll();

    $payStmt = $pdo->prepare(
        'SELECT p.payment_id, p.amount, p.payment_method, p.reference_no, p.paid_at,
                b.booking_id, b.booking_code, b.client_full_name
         FROM payments p
         INNER JOIN bookings b ON b.booking_id = p.booking_id
         WHERE p.reference_no LIKE :q1
            OR p.payment_method LIKE :q2
            OR b.booking_code LIKE :q3
            OR b.client_full_name LIKE :q4
         ORDER BY p.paid_at DESC
         LIMIT 20'
    );
    $payStmt->execute([
        ':q1' => $escapedLike, ':q2' => $escapedLike,
        ':q3' => $escapedLike, ':q4' => $escapedLike,
    ]);
    $payments = $payStmt->fetchAll();
}

$totalMatches = count($bookings) + count($dishes) + count($packages) + count($payments);

render_admin_header('Global Search', $adminUser, '');
?>

<h1 class="page-heading">Global Search</h1>
<p class="page-subheading">
  <?php if ($query === ''): ?>
    Enter a booking code, client name, department, venue, dish, package, or payment reference.
  <?php else: ?>
    Found <strong><?= $totalMatches ?></strong> result(s) for &ldquo;<?= e($query) ?>&rdquo;.
  <?php endif; ?>
</p>

<?php if ($query !== '' && $totalMatches === 0): ?>
  <section class="card">
    <p class="auth-subtitle" style="margin:0;">No matching records found across bookings, menu items, packages, or payments.</p>
  </section>
<?php endif; ?>

<?php if (!empty($bookings)): ?>
  <section class="card">
    <h2 class="card-title">Bookings &amp; Clients (<?= count($bookings) ?>)</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference #</th>
            <th>Classification</th>
            <th>Client / Office</th>
            <th>Event Date &amp; Venue</th>
            <th>Booking Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <?php
              $isGov = $b['client_classification'] === 'GOVERNMENT';
              $sub = $isGov
                ? ($b['government_department'] === 'Other' ? $b['government_office_other'] : $b['government_department'])
                : ($b['event_type'] === 'Other' ? $b['event_description_other'] : $b['event_type']);
            ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td><span class="role-badge"><?= $isGov ? 'Government' : 'Non-Gov' ?></span></td>
              <td><strong><?= e($b['client_full_name']) ?></strong><br><span class="auth-subtitle"><?= e((string) $sub) ?></span></td>
              <td><?= e($b['event_date']) ?><br><span class="auth-subtitle"><?= e($b['event_venue']) ?></span></td>
              <td><span class="status-pill status-pill--<?= e(strtolower((string) $b['booking_status'])) ?>"><?= e(format_status_label((string) $b['booking_status'])) ?></span></td>
              <td>
                <div class="action-group">
                  <a href="booking-details.php?id=<?= (int) $b['booking_id'] ?>" class="btn btn-outline btn-sm">View Details</a>
                  <?php if ($isGov): ?>
                    <a href="download-gov-doc.php?id=<?= (int) $b['booking_id'] ?>" class="btn btn-primary btn-sm">Download PDF</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($dishes)): ?>
  <section class="card">
    <h2 class="card-title">Food Menu Items (<?= count($dishes) ?>)</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Category</th>
            <th>Dish Name</th>
            <th>Status</th>
            <th>Manage</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dishes as $d): ?>
            <tr>
              <td><span class="role-badge"><?= e($d['category_name']) ?></span></td>
              <td><strong><?= e($d['name']) ?></strong></td>
              <td><span class="status-pill <?= $d['is_available'] ? 'status-pill--active' : 'status-pill--inactive' ?>"><?= $d['is_available'] ? 'Available' : 'Hidden' ?></span></td>
              <td><a href="menu.php" class="btn btn-outline btn-sm">Open Menu</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($packages)): ?>
  <section class="card">
    <h2 class="card-title">Catering Packages (<?= count($packages) ?>)</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Package</th>
            <th>Price / Head</th>
            <th>Status</th>
            <th>Manage</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packages as $pkg): ?>
            <tr>
              <td><strong><?= e($pkg['name']) ?></strong><br><span class="auth-subtitle"><?= e($pkg['description']) ?></span></td>
              <td>&#8369;<?= number_format((float) $pkg['price_per_head'], 2) ?></td>
              <td><span class="status-pill <?= $pkg['is_active'] ? 'status-pill--active' : 'status-pill--inactive' ?>"><?= $pkg['is_active'] ? 'Active' : 'Inactive' ?></span></td>
              <td><a href="packages.php" class="btn btn-outline btn-sm">Open Packages</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($payments)): ?>
  <section class="card">
    <h2 class="card-title">Payments (<?= count($payments) ?>)</h2>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Booking #</th>
            <th>Client</th>
            <th>Amount</th>
            <th>Method / Ref</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><strong><?= e($p['booking_code']) ?></strong></td>
              <td><?= e($p['client_full_name']) ?></td>
              <td>&#8369;<?= number_format((float) $p['amount'], 2) ?></td>
              <td><?= e($p['payment_method']) ?><?= !empty($p['reference_no']) ? ' (' . e($p['reference_no']) . ')' : '' ?></td>
              <td><a href="payments.php" class="btn btn-outline btn-sm">Open Payments</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php render_admin_footer(); ?>
