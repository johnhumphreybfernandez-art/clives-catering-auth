<?php
/**
 * Government Booking Document Generator Endpoint
 * CLIVES Catering Management System
 *
 * Waits for the official government booking document template to be uploaded
 * before performing exact field mapping and PDF generation.
 * Downloading never modifies booking_status or payment_status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$bookingId = (int) ($_GET['id'] ?? 0);
$booking = $bookingId > 0 ? get_booking_by_id($pdo, $bookingId) : null;

if ($booking === null || $booking['client_classification'] !== 'GOVERNMENT') {
    set_flash('error', 'Government booking record not found.');
    redirect('bookings-government.php');
}

// Check for uploaded official template under /templates/
$templateDir = __DIR__ . '/../../templates';
$templateFound = false;
if (is_dir($templateDir)) {
    $matches = glob($templateDir . '/government_booking_template.*');
    $templateFound = !empty($matches);
}

render_admin_header('Government Booking Document', $adminUser, 'bookings-gov');
?>

<section class="card" style="max-width:780px;">
  <h1 class="card-title">Government Booking Document Generator</h1>

  <?php if (!$templateFound): ?>
    <div class="alert alert-info" role="status">
      <strong>Awaiting Official Template:</strong> Please upload or provide the official CLIVES Government Booking Document template so its exact layout, tables, headings, and field mappings can be generated as a printable PDF.
    </div>
  <?php endif; ?>

  <p class="auth-subtitle" style="margin-bottom:1rem;">
    Verified database fields ready for automatic template population (booking &amp; payment statuses remain unchanged):
  </p>

  <ul style="margin:0 0 1.25rem 1.25rem; padding:0; line-height:1.7;">
    <li><strong>Booking Reference #:</strong> <?= e($booking['booking_code']) ?></li>
    <li><strong>Government Department / Office:</strong> <?= e($booking['government_department'] === 'Other' ? $booking['government_office_other'] : $booking['government_department']) ?></li>
    <li><strong>Client / Representative:</strong> <?= e($booking['client_full_name']) ?></li>
    <li><strong>Contact Info:</strong> <?= e($booking['contact_number']) ?> &bull; <?= e($booking['gmail_address']) ?></li>
    <li><strong>Event Date &amp; Time:</strong> <?= e($booking['event_date']) ?> (<?= e($booking['event_time']) ?>)</li>
    <li><strong>Venue:</strong> <?= e($booking['event_venue']) ?></li>
    <li><strong>Number of Guests:</strong> <?= (int) $booking['guest_count'] ?></li>
    <li><strong>Package:</strong> <?= e($booking['package_name'] ?? 'Custom') ?></li>
    <li><strong>Pricing:</strong> Total &#8369;<?= number_format((float) $booking['total_amount'], 2) ?> | Paid &#8369;<?= number_format((float) $booking['amount_paid'], 2) ?> | Balance &#8369;<?= number_format(max(0, (float) $booking['total_amount'] - (float) $booking['amount_paid']), 2) ?></li>
  </ul>

  <div class="action-group">
    <a href="bookings-government.php" class="btn btn-outline btn-sm">&larr; Back to Government Bookings</a>
    <a href="booking-details.php?id=<?= (int) $booking['booking_id'] ?>" class="btn btn-primary btn-sm">View Booking Details</a>
  </div>
</section>

<?php render_admin_footer(); ?>
