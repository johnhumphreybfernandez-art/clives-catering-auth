<?php
/**
 * Administrator Dashboard Overview
 * CLIVES Catering Management System
 *
 * All statistics and recent bookings are queried directly from MySQL.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/charts.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$metrics = get_dashboard_metrics($pdo);

// Live Pie Chart Data: Bookings by Classification
$classRows = $pdo->query(
    'SELECT client_classification, COUNT(*) AS total FROM bookings GROUP BY client_classification'
)->fetchAll();
$classMap = ['GOVERNMENT' => 0, 'NON_GOVERNMENT' => 0];
foreach ($classRows as $cr) {
    $classMap[$cr['client_classification']] = (int) $cr['total'];
}
$classificationSlices = [
    ['label' => 'Government', 'value' => $classMap['GOVERNMENT'], 'color' => '#702D3B', 'display' => (string) $classMap['GOVERNMENT']],
    ['label' => 'Non-Government', 'value' => $classMap['NON_GOVERNMENT'], 'color' => '#5C8A61', 'display' => (string) $classMap['NON_GOVERNMENT']],
];

// Live Pie Chart Data: Bookings by Status
$statusRows = $pdo->query(
    'SELECT booking_status, COUNT(*) AS total FROM bookings GROUP BY booking_status'
)->fetchAll();
$statusMap = ['PENDING' => 0, 'APPROVED' => 0, 'REJECTED' => 0, 'COMPLETED' => 0, 'CANCELLED' => 0];
foreach ($statusRows as $sr) {
    $statusMap[$sr['booking_status']] = (int) $sr['total'];
}
$statusSlices = [
    ['label' => 'Pending', 'value' => $statusMap['PENDING'], 'color' => '#D49A2A', 'display' => (string) $statusMap['PENDING']],
    ['label' => 'Approved', 'value' => $statusMap['APPROVED'], 'color' => '#4E8054', 'display' => (string) $statusMap['APPROVED']],
    ['label' => 'Completed', 'value' => $statusMap['COMPLETED'], 'color' => '#702D3B', 'display' => (string) $statusMap['COMPLETED']],
    ['label' => 'Rejected', 'value' => $statusMap['REJECTED'], 'color' => '#B54B5D', 'display' => (string) $statusMap['REJECTED']],
    ['label' => 'Cancelled', 'value' => $statusMap['CANCELLED'], 'color' => '#777777', 'display' => (string) $statusMap['CANCELLED']],
];

$recentStmt = $pdo->query(
    'SELECT b.booking_id, b.booking_code, b.client_classification, b.government_department,
            b.government_office_other, b.event_type, b.event_description_other,
            b.client_full_name, b.event_date, b.event_time, b.guest_count,
            b.booking_status, b.payment_status, b.total_amount, b.created_at,
            cp.name AS package_name
     FROM bookings b
     LEFT JOIN catering_packages cp ON cp.package_id = b.package_id
     ORDER BY b.created_at DESC
     LIMIT 10'
);
$recentBookings = $recentStmt->fetchAll();

render_admin_header('Dashboard', $adminUser, 'dashboard');
?>

<h1 class="page-heading">Dashboard Overview</h1>
<p class="page-subheading">Live operational metrics for CLIVES Catering (&ldquo;A Creative Catering&rdquo;).</p>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Bookings</div>
    <div class="stat-value"><?= $metrics['total_bookings'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Requests</div>
    <div class="stat-value"><?= $metrics['pending_requests'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Confirmed Events</div>
    <div class="stat-value"><?= $metrics['confirmed_events'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Revenue</div>
    <div class="stat-value">&#8369;<?= number_format($metrics['total_revenue'], 2) ?></div>
  </div>
</div>

<div class="dashboard-grid" style="margin-bottom:1.5rem;">
  <?php render_pie_chart('Bookings by Classification', $classificationSlices, 'No bookings submitted yet.'); ?>
  <?php render_pie_chart('Bookings by Status', $statusSlices, 'No bookings submitted yet.'); ?>
</div>

<section class="card" aria-labelledby="recent-bookings-heading">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
    <h2 id="recent-bookings-heading" class="card-title" style="margin:0; border:none; padding:0;">Recent Bookings &amp; Activities</h2>
    <div class="action-group">
      <a href="bookings-government.php" class="btn btn-outline btn-sm">Government Bookings</a>
      <a href="bookings-nongovernment.php" class="btn btn-outline btn-sm">Non-Government Bookings</a>
    </div>
  </div>

  <?php if (empty($recentBookings)): ?>
    <p class="auth-subtitle">No bookings recorded yet. Submitted client requests will appear here automatically.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference #</th>
            <th>Classification</th>
            <th>Client / Office</th>
            <th>Event Date</th>
            <th>Guests</th>
            <th>Booking Status</th>
            <th>Payment Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentBookings as $b): ?>
            <?php
              $isGov = $b['client_classification'] === 'GOVERNMENT';
              $subLabel = $isGov
                ? ($b['government_department'] === 'Other' ? $b['government_office_other'] : $b['government_department'])
                : ($b['event_type'] === 'Other' ? $b['event_description_other'] : $b['event_type']);
            ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td><span class="role-badge"><?= $isGov ? 'Government' : 'Non-Gov' ?></span></td>
              <td>
                <strong><?= e($b['client_full_name']) ?></strong><br>
                <span class="auth-subtitle"><?= e((string) $subLabel) ?></span>
              </td>
              <td><?= e($b['event_date']) ?> <span class="auth-subtitle">(<?= e($b['event_time']) ?>)</span></td>
              <td><?= (int) $b['guest_count'] ?></td>
              <td>
                <span class="status-pill status-pill--<?= e(strtolower((string) $b['booking_status'])) ?>">
                  <?= e(format_status_label((string) $b['booking_status'])) ?>
                </span>
              </td>
              <td>
                <span class="status-pill status-pill--<?= e(strtolower((string) $b['payment_status'])) ?>">
                  <?= e(format_status_label((string) $b['payment_status'])) ?>
                </span>
              </td>
              <td>
                <a href="booking-details.php?id=<?= (int) $b['booking_id'] ?>" class="btn btn-outline btn-sm">View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php render_admin_footer(); ?>
