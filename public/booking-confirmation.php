<?php
/**
 * Booking Confirmation Page
 * Displays the submitted catering request reference code and summary.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catering.php';
require_once __DIR__ . '/../includes/layout.php';

start_secure_session();

$code = trim((string) ($_GET['code'] ?? ''));
$pdo = get_pdo();
$booking = $code !== '' ? get_booking_by_code($pdo, $code) : null;

render_public_header('Booking Confirmation');
?>

<section class="card" style="max-width:760px; margin:0 auto;">
  <?php if ($booking === null): ?>
    <h1 class="card-title">Booking Not Found</h1>
    <p class="auth-subtitle" style="margin-bottom:1.25rem;">
      We could not locate a catering request with that reference code.
    </p>
    <a href="index.php" class="btn btn-primary">Return to Catering Portal</a>
  <?php else: ?>
    <div class="alert alert-success" role="status">
      Your catering request has been submitted! Reference Code: <strong><?= e($booking['booking_code']) ?></strong>
    </div>

    <h1 class="card-title">Catering Request Summary</h1>

    <div class="form-grid-2" style="margin-bottom:1.25rem;">
      <div>
        <p><strong>Client Name:</strong> <?= e($booking['client_full_name']) ?></p>
        <p><strong>Contact Number:</strong> <?= e($booking['contact_number']) ?></p>
        <p><strong>Gmail Address:</strong> <?= e($booking['gmail_address']) ?></p>
        <p>
          <strong>Classification:</strong>
          <?php if ($booking['client_classification'] === 'GOVERNMENT'): ?>
            Government (<?= e($booking['government_department'] === 'Other' ? $booking['government_office_other'] : $booking['government_department']) ?>)
          <?php else: ?>
            Non-Government (<?= e($booking['event_type'] === 'Other' ? $booking['event_description_other'] : $booking['event_type']) ?>)
          <?php endif; ?>
        </p>
      </div>
      <div>
        <p><strong>Event Date:</strong> <?= e($booking['event_date']) ?></p>
        <p><strong>Event Time:</strong> <?= e($booking['event_time']) ?></p>
        <p><strong>Venue:</strong> <?= e($booking['event_venue']) ?></p>
        <p><strong>Estimated Guests:</strong> <?= (int) $booking['guest_count'] ?></p>
        <?php if (!empty($booking['package_name'])): ?>
          <p><strong>Package:</strong> <?= e($booking['package_name']) ?> (&#8369;<?= number_format((float) $booking['price_per_head'], 2) ?>/head)</p>
        <?php endif; ?>
      </div>
    </div>

    <h2 style="font-size:1rem; color:var(--clives-maroon); margin-bottom:0.5rem;">Selected Menu Items</h2>
    <ul style="margin:0 0 1.5rem 1.25rem; padding:0;">
      <?php foreach ($booking['items'] as $item): ?>
        <li><?= e($item['name']) ?> <span style="color:var(--clives-text-muted);">(<?= e($item['category_name']) ?>)</span></li>
      <?php endforeach; ?>
    </ul>

    <a href="index.php" class="btn btn-primary">Submit Another Request</a>
  <?php endif; ?>
</section>

<?php render_public_footer(); ?>
