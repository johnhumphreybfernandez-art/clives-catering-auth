<?php
/**
 * Booking Details Page
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$bookingId = (int) ($_GET['id'] ?? $_POST['booking_id'] ?? 0);
$booking = $bookingId > 0 ? get_booking_by_id($pdo, $bookingId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $booking !== null) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('booking-details.php?id=' . $bookingId);
    }

    $newStatus = (string) ($_POST['booking_status'] ?? '');
    $res = update_booking_status($pdo, $bookingId, $newStatus);
    set_flash($res['success'] ? 'success' : 'error', $res['success'] ? 'Booking status updated.' : $res['error']);
    redirect('booking-details.php?id=' . $bookingId);
}

$activeNav = $booking && $booking['client_classification'] === 'GOVERNMENT' ? 'bookings-gov' : 'bookings-nongov';
render_admin_header('Booking Details', $adminUser, $activeNav);
?>

<?php if ($booking === null): ?>
  <section class="card">
    <h1 class="card-title">Booking Not Found</h1>
    <p class="auth-subtitle">The requested booking record does not exist.</p>
    <a href="dashboard.php" class="btn btn-primary btn-sm">Back to Dashboard</a>
  </section>
<?php else: ?>
  <?php
    $isGov = $booking['client_classification'] === 'GOVERNMENT';
    $balance = max(0, (float) $booking['total_amount'] - (float) $booking['amount_paid']);
  ?>
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem;">
    <div>
      <h1 class="page-heading">Booking <?= e($booking['booking_code']) ?></h1>
      <p class="page-subheading" style="margin:0;">
        Submitted <?= e($booking['created_at']) ?> &bull;
        <span class="role-badge"><?= $isGov ? 'Government Booking' : 'Non-Government Booking' ?></span>
      </p>
    </div>
    <div class="action-group">
      <a href="<?= $isGov ? 'bookings-government.php' : 'bookings-nongovernment.php' ?>" class="btn btn-outline btn-sm">&larr; Back to List</a>
      <?php if ($isGov): ?>
        <a href="download-gov-doc.php?id=<?= (int) $booking['booking_id'] ?>" class="btn btn-primary btn-sm">Download Document</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="dashboard-grid">
    <section class="card">
      <h2 class="card-title">Client &amp; Event Information</h2>
      <p><strong>Client / Representative:</strong> <?= e($booking['client_full_name']) ?></p>
      <?php if ($isGov): ?>
        <p><strong>Government Department:</strong> <?= e($booking['government_department'] === 'Other' ? $booking['government_office_other'] : $booking['government_department']) ?></p>
      <?php else: ?>
        <p><strong>Event Type:</strong> <?= e($booking['event_type'] === 'Other' ? $booking['event_description_other'] : $booking['event_type']) ?></p>
      <?php endif; ?>
      <p><strong>Contact Number:</strong> <?= e($booking['contact_number']) ?></p>
      <p><strong>Email Address:</strong> <?= e($booking['gmail_address']) ?></p>
      <p><strong>Event Date &amp; Time:</strong> <?= e($booking['event_date']) ?> at <?= e($booking['event_time']) ?></p>
      <p><strong>Venue:</strong> <?= e($booking['event_venue']) ?></p>
      <p><strong>Number of Guests:</strong> <?= (int) $booking['guest_count'] ?></p>
      <?php if (!empty($booking['special_requests'])): ?>
        <p><strong>Special Requests:</strong> <?= e($booking['special_requests']) ?></p>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2 class="card-title">Package, Pricing &amp; Status</h2>
      <p><strong>Package:</strong> <?= e($booking['package_name'] ?? 'Custom Selection') ?></p>
      <p><strong>Total Amount:</strong> &#8369;<?= number_format((float) $booking['total_amount'], 2) ?></p>
      <p><strong>Amount Paid (Downpayment):</strong> &#8369;<?= number_format((float) $booking['amount_paid'], 2) ?></p>
      <p><strong>Remaining Balance:</strong> &#8369;<?= number_format($balance, 2) ?></p>
      <p>
        <strong>Booking Status:</strong>
        <span class="status-pill status-pill--<?= e(strtolower((string) $booking['booking_status'])) ?>">
          <?= e(format_status_label((string) $booking['booking_status'])) ?>
        </span>
      </p>
      <p>
        <strong>Payment Status:</strong>
        <span class="status-pill status-pill--<?= e(strtolower((string) $booking['payment_status'])) ?>">
          <?= e(format_status_label((string) $booking['payment_status'])) ?>
        </span>
      </p>

      <form method="post" action="booking-details.php?id=<?= (int) $booking['booking_id'] ?>" style="display:flex; gap:0.5rem; align-items:center; margin-top:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
        <select name="booking_status" class="form-control" style="width:auto;">
          <?php foreach (BOOKING_STATUSES as $st): ?>
            <option value="<?= $st ?>" <?= $booking['booking_status'] === $st ? 'selected' : '' ?>><?= e(format_status_label($st)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
      </form>
    </section>
  </div>

  <section class="card">
    <h2 class="card-title">Selected Food / Viands</h2>
    <?php if (empty($booking['items'])): ?>
      <p class="auth-subtitle">No dishes selected.</p>
    <?php else: ?>
      <ul style="margin:0; padding-left:1.25rem;">
        <?php foreach ($booking['items'] as $item): ?>
          <li><strong><?= e($item['name']) ?></strong> <span class="auth-subtitle">(<?= e($item['category_name']) ?>)</span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php render_admin_footer(); ?>
