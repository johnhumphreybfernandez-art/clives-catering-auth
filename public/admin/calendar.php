<?php
/**
 * Event Calendar
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$month = trim((string) ($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$stmt = $pdo->prepare(
    "SELECT booking_id, booking_code, client_classification, government_department,
            government_office_other, event_type, event_description_other,
            client_full_name, event_date, event_time, event_venue, guest_count, booking_status
     FROM bookings
     WHERE event_date LIKE :month_prefix AND booking_status NOT IN ('REJECTED', 'CANCELLED')
     ORDER BY event_date ASC, event_time ASC"
);
$stmt->execute([':month_prefix' => $month . '-%']);
$events = $stmt->fetchAll();

render_admin_header('Event Calendar', $adminUser, 'calendar');
?>

<h1 class="page-heading">Event Calendar</h1>
<p class="page-subheading">Scheduled catering events for <?= e(date('F Y', strtotime($month . '-01'))) ?>.</p>

<section class="card">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
    <h2 class="card-title" style="margin:0; border:none; padding:0;">Scheduled Events (<?= count($events) ?>)</h2>
    <form method="get" action="calendar.php" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
      <input type="month" name="month" value="<?= e($month) ?>" class="form-control" style="padding:0.35rem 0.6rem; width:auto;">
      <button type="submit" class="btn btn-outline btn-sm">View Month</button>
    </form>
  </div>

  <?php if (empty($events)): ?>
    <p class="auth-subtitle">No active events scheduled for this month.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Date &amp; Time</th>
            <th>Reference #</th>
            <th>Client / Classification</th>
            <th>Venue</th>
            <th>Guests</th>
            <th>Status</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($events as $ev): ?>
            <?php
              $isGov = $ev['client_classification'] === 'GOVERNMENT';
              $label = $isGov
                ? ($ev['government_department'] === 'Other' ? $ev['government_office_other'] : $ev['government_department'])
                : ($ev['event_type'] === 'Other' ? $ev['event_description_other'] : $ev['event_type']);
            ?>
            <tr>
              <td><strong><?= e($ev['event_date']) ?></strong><br><span class="auth-subtitle"><?= e($ev['event_time']) ?></span></td>
              <td><?= e($ev['booking_code']) ?></td>
              <td><strong><?= e($ev['client_full_name']) ?></strong><br><span class="role-badge"><?= e((string) $label) ?></span></td>
              <td><?= e($ev['event_venue']) ?></td>
              <td><?= (int) $ev['guest_count'] ?></td>
              <td><span class="status-pill status-pill--<?= e(strtolower((string) $ev['booking_status'])) ?>"><?= e(format_status_label((string) $ev['booking_status'])) ?></span></td>
              <td><a href="booking-details.php?id=<?= (int) $ev['booking_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php render_admin_footer(); ?>
