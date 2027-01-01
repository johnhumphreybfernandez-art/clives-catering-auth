<?php
/**
 * Non-Government Bookings Management
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('bookings-nongovernment.php');
    }

    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    $newStatus = match ($action) {
        'approve' => 'APPROVED',
        'reject' => 'REJECTED',
        'update_status' => (string) ($_POST['booking_status'] ?? ''),
        default => '',
    };

    if ($newStatus !== '') {
        $res = update_booking_status($pdo, $bookingId, $newStatus);
        set_flash($res['success'] ? 'success' : 'error', $res['success'] ? 'Non-government booking status updated to ' . format_status_label($newStatus) . '.' : $res['error']);
    }
    redirect('bookings-nongovernment.php');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$bookings = get_bookings_by_classification($pdo, 'NON_GOVERNMENT', $statusFilter !== '' ? $statusFilter : null);

render_admin_header('Non-Government Bookings', $adminUser, 'bookings-nongov');
?>

<h1 class="page-heading">Non-Government Bookings</h1>
<p class="page-subheading">Manage private celebrations, weddings, corporate events, and other non-government bookings.</p>

<section class="card">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
    <h2 class="card-title" style="margin:0; border:none; padding:0;">Non-Government Requests (<?= count($bookings) ?>)</h2>
    <form method="get" action="bookings-nongovernment.php" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
      <select name="status" class="form-control" style="padding:0.35rem 0.6rem; font-size:0.85rem; width:auto;">
        <option value="">All Statuses</option>
        <?php foreach (BOOKING_STATUSES as $st): ?>
          <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(format_status_label($st)) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline btn-sm">Filter</button>
    </form>
  </div>

  <?php if (empty($bookings)): ?>
    <p class="auth-subtitle">No non-government bookings found.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference #</th>
            <th>Client &amp; Event Type</th>
            <th>Contact &amp; Email</th>
            <th>Event Schedule</th>
            <th>Venue</th>
            <th>Guests</th>
            <th>Package</th>
            <th>Booking Status</th>
            <th>Payment Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <?php
              $eventLabel = $b['event_type'] === 'Other'
                ? ($b['event_description_other'] ?: 'Other')
                : $b['event_type'];
            ?>
            <tr>
              <td><strong><?= e($b['booking_code']) ?></strong></td>
              <td>
                <strong><?= e($b['client_full_name']) ?></strong><br>
                <span class="role-badge"><?= e((string) $eventLabel) ?></span>
              </td>
              <td>
                <?= e($b['contact_number']) ?><br>
                <span class="auth-subtitle"><?= e($b['gmail_address']) ?></span>
              </td>
              <td>
                <strong><?= e($b['event_date']) ?></strong><br>
                <span class="auth-subtitle"><?= e($b['event_time']) ?></span>
              </td>
              <td><?= e($b['event_venue']) ?></td>
              <td><?= (int) $b['guest_count'] ?></td>
              <td><?= e($b['package_name'] ?? 'Custom') ?></td>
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
                <div class="action-group">
                  <a href="booking-details.php?id=<?= (int) $b['booking_id'] ?>" class="btn btn-outline btn-sm">View Details</a>
                  <?php if ($b['booking_status'] !== 'APPROVED'): ?>
                    <form method="post" action="bookings-nongovernment.php" style="margin:0;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                      <input type="hidden" name="action" value="approve">
                      <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($b['booking_status'] !== 'REJECTED'): ?>
                    <form method="post" action="bookings-nongovernment.php" style="margin:0;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                      <input type="hidden" name="action" value="reject">
                      <button type="submit" class="btn btn-danger-outline btn-sm">Reject</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="bookings-nongovernment.php" style="display:flex; gap:0.25rem; margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                    <input type="hidden" name="action" value="update_status">
                    <select name="booking_status" class="form-control" style="padding:0.28rem 0.4rem; font-size:0.8rem; width:auto;" aria-label="Update status">
                      <?php foreach (BOOKING_STATUSES as $st): ?>
                        <option value="<?= $st ?>" <?= $b['booking_status'] === $st ? 'selected' : '' ?>><?= e(format_status_label($st)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline btn-sm">Update</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php render_admin_footer(); ?>
