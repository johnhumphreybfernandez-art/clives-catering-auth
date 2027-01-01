<?php
/**
 * Payments Management
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/layout.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$payError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('payments.php');
    }

    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = (string) ($_POST['payment_method'] ?? 'Cash');
    $refNo = (string) ($_POST['reference_no'] ?? '');
    $notes = (string) ($_POST['notes'] ?? '');

    $res = record_booking_payment($pdo, $bookingId, $amount, $method, $refNo, $notes, (int) $adminUser['user_id']);
    if ($res['success']) {
        set_flash('success', 'Payment recorded and booking payment status updated.');
        redirect('payments.php');
    }
    $payError = $res['error'];
}

$bookings = $pdo->query(
    "SELECT booking_id, booking_code, client_full_name, total_amount, amount_paid, payment_status
     FROM bookings
     WHERE booking_status NOT IN ('REJECTED', 'CANCELLED')
     ORDER BY created_at DESC"
)->fetchAll();

$payments = $pdo->query(
    'SELECT p.*, b.booking_code, b.client_full_name, u.full_name AS admin_name
     FROM payments p
     INNER JOIN bookings b ON b.booking_id = p.booking_id
     LEFT JOIN users u ON u.user_id = p.recorded_by
     ORDER BY p.paid_at DESC
     LIMIT 30'
)->fetchAll();

render_admin_header('Payments', $adminUser, 'payments');
?>

<h1 class="page-heading">Payments Tracking</h1>
<p class="page-subheading">Record downpayments and full settlements against catering bookings.</p>

<?php if ($payError !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($payError) ?></div>
<?php endif; ?>

<div class="dashboard-grid">
  <section class="card">
    <h2 class="card-title">Record Payment</h2>
    <form method="post" action="payments.php" novalidate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="booking_id" class="form-label">Booking</label>
        <select id="booking_id" name="booking_id" class="form-control" required>
          <option value="">-- Select Booking --</option>
          <?php foreach ($bookings as $b): ?>
            <option value="<?= (int) $b['booking_id'] ?>">
              <?= e($b['booking_code']) ?> — <?= e($b['client_full_name']) ?> (<?= e(format_status_label((string) $b['payment_status'])) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label for="amount" class="form-label">Amount (&#8369;)</label>
          <input type="number" step="0.01" min="1" id="amount" name="amount" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="payment_method" class="form-label">Method</label>
          <select id="payment_method" name="payment_method" class="form-control">
            <option value="Cash">Cash</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="GCash">GCash</option>
            <option value="Check / LDDAP">Check / LDDAP</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="reference_no" class="form-label">Reference / OR Number (Optional)</label>
        <input type="text" id="reference_no" name="reference_no" class="form-control">
      </div>
      <div class="form-group">
        <label for="notes" class="form-label">Notes (Optional)</label>
        <input type="text" id="notes" name="notes" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Record Payment</button>
    </form>
  </section>

  <section class="card">
    <h2 class="card-title">Recent Payment Transactions</h2>
    <?php if (empty($payments)): ?>
      <p class="auth-subtitle">No payments recorded yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Booking #</th>
              <th>Client</th>
              <th>Amount</th>
              <th>Method</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><strong><?= e($p['booking_code']) ?></strong></td>
                <td><?= e($p['client_full_name']) ?></td>
                <td>&#8369;<?= number_format((float) $p['amount'], 2) ?></td>
                <td><?= e($p['payment_method']) ?></td>
                <td><?= e($p['paid_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php render_admin_footer(); ?>
