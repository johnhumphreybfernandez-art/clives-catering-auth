<?php
/**
 * Reports & Analytics (Database-Driven)
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/charts.php';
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

$revSlices = [];
$classColors = ['GOVERNMENT' => '#702D3B', 'NON_GOVERNMENT' => '#5C8A61'];
foreach ($byClass as $row) {
    $revSlices[] = [
        'label' => $row['client_classification'] === 'GOVERNMENT' ? 'Government' : 'Non-Government',
        'value' => (float) $row['total_collected'],
        'color' => $classColors[$row['client_classification']] ?? '#777777',
        'display' => 'PHP ' . number_format((float) $row['total_collected'], 2),
    ];
}

$statusSlices = [];
$statusColors = [
    'PENDING' => '#D49A2A',
    'APPROVED' => '#4E8054',
    'COMPLETED' => '#702D3B',
    'REJECTED' => '#B54B5D',
    'CANCELLED' => '#777777',
];
foreach ($byStatus as $row) {
    $st = (string) $row['booking_status'];
    $statusSlices[] = [
        'label' => format_status_label($st),
        'value' => (int) $row['total'],
        'color' => $statusColors[$st] ?? '#777777',
        'display' => (string) ((int) $row['total']),
    ];
}

render_admin_header('Reports', $adminUser, 'reports');
?>

<h1 class="page-heading">Business Reports</h1>
<p class="page-subheading">Real-time booking volume and revenue breakdown from database records.</p>

<div class="dashboard-grid" style="margin-bottom:1.5rem;">
  <?php render_pie_chart('Collected Revenue Share', $revSlices, 'No revenue collected yet.'); ?>
  <?php render_pie_chart('Booking Status Distribution', $statusSlices, 'No bookings available yet.'); ?>
</div>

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
