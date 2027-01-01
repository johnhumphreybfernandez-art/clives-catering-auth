<?php
/**
 * Reports & Analytics (Database-Driven)
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$byClass = $pdo->query(
    'SELECT client_classification,
            COUNT(*) AS total,
            COALESCE(SUM(total_amount), 0) AS total_billed,
            COALESCE(SUM(amount_paid), 0) AS total_collected
     FROM bookings
     GROUP BY client_classification'
)->fetchAll();

$byStatus = $pdo->query(
    'SELECT booking_status, COUNT(*) AS total
     FROM bookings
     GROUP BY booking_status'
)->fetchAll();

render_admin_header('Reports', $adminUser, 'reports');
?>

<h1 class="page-heading">Business Reports</h1>
<p class="page-subheading">Real-time booking volume and revenue breakdown from database records.</p>

<div class="dashboard-grid">
  <section class="card">
    <h2 class="card-title">Bookings &amp; Revenue by Classification</h2>
    <?php if (empty($byClass)): ?>
      <p class="auth-subtitle">No booking data available yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Classification</th>
              <th>Bookings</th>
              <th>Total Billed</th>
              <th>Collected Revenue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byClass as $row): ?>
              <tr>
                <td><strong><?= $row['client_classification'] === 'GOVERNMENT' ? 'Government' : 'Non-Government' ?></strong></td>
                <td><?= (int) $row['total'] ?></td>
                <td>&#8369;<?= number_format((float) $row['total_billed'], 2) ?></td>
                <td>&#8369;<?= number_format((float) $row['total_collected'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2 class="card-title">Bookings by Status</h2>
    <?php if (empty($byStatus)): ?>
      <p class="auth-subtitle">No booking data available yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Status</th>
              <th>Count</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byStatus as $row): ?>
              <tr>
                <td>
                  <span class="status-pill status-pill--<?= e(strtolower((string) $row['booking_status'])) ?>">
                    <?= e(format_status_label((string) $row['booking_status'])) ?>
                  </span>
                </td>
                <td><strong><?= (int) $row['total'] ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php render_admin_footer(); ?>
