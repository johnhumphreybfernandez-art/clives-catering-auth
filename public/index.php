<?php
/**
 * Public Guest Catering Portal & Booking Request Form
 * CLIVES Catering Management System
 *
 * Customers browse food by category and submit catering requests without
 * creating an account or logging in.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catering.php';
require_once __DIR__ . '/../includes/layout.php';

start_secure_session();

$pdo = get_pdo();
$categories = get_active_categories($pdo);
$foodItems = get_available_food_items($pdo);
$packages = get_active_packages($pdo);

$errors = [];
$formError = null;
$old = [
    'client_classification' => 'GOVERNMENT',
    'government_department' => '',
    'government_office_other' => '',
    'event_type' => '',
    'event_description_other' => '',
    'client_full_name' => '',
    'contact_number' => '',
    'gmail_address' => '',
    'event_date' => '',
    'event_time' => '',
    'event_venue' => '',
    'guest_count' => '50',
    'package_id' => '',
    'special_requests' => '',
    'food_items' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $default) {
        if ($key === 'food_items') {
            $old['food_items'] = isset($_POST['food_items']) && is_array($_POST['food_items'])
                ? array_map('intval', $_POST['food_items'])
                : [];
        } else {
            $old[$key] = trim((string) ($_POST[$key] ?? $default));
        }
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $formError = 'Your session expired. Please refresh the page and submit your booking again.';
    } else {
        $result = create_guest_booking($pdo, $_POST);
        if ($result['success']) {
            redirect('booking-confirmation.php?code=' . urlencode($result['booking_code']));
        }
        $errors = $result['errors'];
        $formError = 'Please review the highlighted fields below before submitting your catering request.';
    }
}

render_public_header('Catering Services & Booking');
?>

<section class="hero-banner">
  <div class="hero-copy">
    <span class="hero-kicker">Founded 2002 &bull; &ldquo;A Creative Catering&rdquo;</span>
    <h1 class="hero-title">Plan Your Catering Event with CLIVES</h1>
    <p class="hero-text">
      Browse our curated food selections by category, select a package, and submit your event request directly—no account or registration required.
    </p>
  </div>
  <div>
    <a href="#classification" class="btn btn-primary">Start Booking Request</a>
  </div>
</section>

<?php if ($formError !== null): ?>
  <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<form method="post" action="index.php" novalidate>
  <?= csrf_field() ?>

  <!-- Step 1: Client Classification & Contact Information -->
  <section id="classification" class="card" aria-labelledby="classification-heading">
    <h2 id="classification-heading" class="card-title">1. Client Classification &amp; Information</h2>

    <div class="classification-grid" role="radiogroup" aria-label="Client Classification">
      <label class="choice-card" data-classification="GOVERNMENT">
        <input
          type="radio"
          name="client_classification"
          value="GOVERNMENT"
          <?= $old['client_classification'] === 'GOVERNMENT' ? 'checked' : '' ?>
        >
        <span class="choice-card-title">Government Client</span>
        <span class="choice-card-desc">For government agencies, offices, and official public functions.</span>
      </label>

      <label class="choice-card" data-classification="NON_GOVERNMENT">
        <input
          type="radio"
          name="client_classification"
          value="NON_GOVERNMENT"
          <?= $old['client_classification'] === 'NON_GOVERNMENT' ? 'checked' : '' ?>
        >
        <span class="choice-card-title">Non-Government Client</span>
        <span class="choice-card-desc">For private celebrations, weddings, parties, and corporate events.</span>
      </label>
    </div>
    <?php if (isset($errors['client_classification'])): ?>
      <div class="field-error" style="margin-bottom:1rem;"><?= e($errors['client_classification']) ?></div>
    <?php endif; ?>

    <!-- Government-Only Fields -->
    <div id="gov-fields" class="form-grid-2" style="margin-bottom:1rem;">
      <div class="form-group">
        <label for="government_department" class="form-label">Government Department</label>
        <select id="government_department" name="government_department" class="form-control<?= isset($errors['government_department']) ? ' is-invalid' : '' ?>">
          <option value="">-- Select Department --</option>
          <?php foreach (GOVERNMENT_DEPARTMENTS as $dept): ?>
            <option value="<?= e($dept) ?>" <?= $old['government_department'] === $dept ? 'selected' : '' ?>>
              <?= e($dept) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['government_department'])): ?>
          <div class="field-error"><?= e($errors['government_department']) ?></div>
        <?php endif; ?>
      </div>

      <div id="gov-other-wrap" class="form-group is-hidden">
        <label for="government_office_other" class="form-label">Government Office Name</label>
        <input
          type="text"
          id="government_office_other"
          name="government_office_other"
          class="form-control<?= isset($errors['government_office_other']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['government_office_other']) ?>"
          placeholder="Specify government agency or office"
        >
        <?php if (isset($errors['government_office_other'])): ?>
          <div class="field-error"><?= e($errors['government_office_other']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Non-Government-Only Fields -->
    <div id="nongov-fields" class="form-grid-2 is-hidden" style="margin-bottom:1rem;">
      <div class="form-group">
        <label for="event_type" class="form-label">Event Type</label>
        <select id="event_type" name="event_type" class="form-control<?= isset($errors['event_type']) ? ' is-invalid' : '' ?>">
          <option value="">-- Select Event Type --</option>
          <?php foreach (NON_GOVERNMENT_EVENT_TYPES as $type): ?>
            <option value="<?= e($type) ?>" <?= $old['event_type'] === $type ? 'selected' : '' ?>>
              <?= e($type) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['event_type'])): ?>
          <div class="field-error"><?= e($errors['event_type']) ?></div>
        <?php endif; ?>
      </div>

      <div id="event-other-wrap" class="form-group is-hidden">
        <label for="event_description_other" class="form-label">Event Description</label>
        <input
          type="text"
          id="event_description_other"
          name="event_description_other"
          class="form-control<?= isset($errors['event_description_other']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['event_description_other']) ?>"
          placeholder="Describe your event"
        >
        <?php if (isset($errors['event_description_other'])): ?>
          <div class="field-error"><?= e($errors['event_description_other']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Shared Client Contact Fields -->
    <div class="form-grid-2">
      <div class="form-group">
        <label for="client_full_name" class="form-label">Client Full Name</label>
        <input
          type="text"
          id="client_full_name"
          name="client_full_name"
          class="form-control<?= isset($errors['client_full_name']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['client_full_name']) ?>"
          placeholder="Juan Dela Cruz"
          required
        >
        <?php if (isset($errors['client_full_name'])): ?>
          <div class="field-error"><?= e($errors['client_full_name']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="contact_number" class="form-label">Contact Number</label>
        <input
          type="tel"
          id="contact_number"
          name="contact_number"
          class="form-control<?= isset($errors['contact_number']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['contact_number']) ?>"
          placeholder="+63 912 345 6789"
          required
        >
        <?php if (isset($errors['contact_number'])): ?>
          <div class="field-error"><?= e($errors['contact_number']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-group" style="margin-bottom:0;">
      <label for="gmail_address" class="form-label">Gmail Address</label>
      <input
        type="email"
        id="gmail_address"
        name="gmail_address"
        class="form-control<?= isset($errors['gmail_address']) ? ' is-invalid' : '' ?>"
        value="<?= e($old['gmail_address']) ?>"
        placeholder="yourname@gmail.com"
        required
      >
      <?php if (isset($errors['gmail_address'])): ?>
        <div class="field-error"><?= e($errors['gmail_address']) ?></div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Step 2: Official CLIVES Food Catalog (Category-Based) -->
  <section id="food-catalog" class="card" aria-labelledby="catalog-heading">
    <h2 id="catalog-heading" class="card-title">2. Official CLIVES Food Catalog</h2>

    <div class="selection-summary-bar">
      <span>Browse dishes by category and select the items for your event menu.</span>
      <strong>Selected Dishes: <span id="selected-dish-count">0</span></strong>
    </div>

    <?php if (isset($errors['food_items'])): ?>
      <div class="alert alert-error" role="alert"><?= e($errors['food_items']) ?></div>
    <?php endif; ?>

    <div class="category-tabs" role="tablist" aria-label="Food Categories">
      <button type="button" class="category-tab is-active" data-category="all" role="tab" aria-selected="true">
        All Categories
      </button>
      <?php foreach ($categories as $cat): ?>
        <button
          type="button"
          class="category-tab"
          data-category="<?= (int) $cat['category_id'] ?>"
          role="tab"
          aria-selected="false"
        >
          <?= e($cat['name']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <?php if (empty($foodItems)): ?>
      <p class="auth-subtitle">No menu items are currently available. Please check back soon.</p>
    <?php else: ?>
      <div class="food-grid">
        <?php foreach ($foodItems as $item): ?>
          <?php $checked = in_array((int) $item['item_id'], $old['food_items'], true); ?>
          <article class="food-card<?= $checked ? ' is-selected' : '' ?>" data-category-id="<?= (int) $item['category_id'] ?>">
            <div>
              <div class="food-card-cat"><?= e($item['category_name']) ?></div>
              <h3 class="food-card-name"><?= e($item['name']) ?></h3>
              <?php if (!empty($item['description'])): ?>
                <p class="food-card-desc"><?= e($item['description']) ?></p>
              <?php endif; ?>
            </div>
            <label class="food-select-label">
              <input
                type="checkbox"
                class="food-checkbox"
                name="food_items[]"
                value="<?= (int) $item['item_id'] ?>"
                <?= $checked ? 'checked' : '' ?>
              >
              <span>Select Dish</span>
            </label>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Step 3: Packages & Event Details -->
  <section id="packages" class="card" aria-labelledby="event-heading">
    <h2 id="event-heading" class="card-title">3. Catering Package &amp; Event Details</h2>

    <?php if (!empty($packages)): ?>
      <div class="packages-grid" role="radiogroup" aria-label="Catering Packages">
        <?php foreach ($packages as $pkg): ?>
          <label class="package-card">
            <input
              type="radio"
              name="package_id"
              value="<?= (int) $pkg['package_id'] ?>"
              data-package-name="<?= e($pkg['name']) ?>"
              data-min-guests="<?= (int) $pkg['min_guests'] ?>"
              <?= (string) $pkg['package_id'] === (string) $old['package_id'] ? 'checked' : '' ?>
            >
            <span class="choice-card-title"><?= e($pkg['name']) ?></span>
            <span class="package-price">&#8369;<?= number_format((float) $pkg['price_per_head'], 2) ?> / head</span>
            <span class="choice-card-desc">
              <?= e($pkg['description']) ?> (Min. <?= (int) $pkg['min_guests'] ?> guests, up to <?= (int) $pkg['max_dishes'] ?> dishes)
            </span>
          </label>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="event_date" class="form-label">Event Date</label>
        <input
          type="date"
          id="event_date"
          name="event_date"
          class="form-control<?= isset($errors['event_date']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['event_date']) ?>"
          min="<?= date('Y-m-d') ?>"
          required
        >
        <?php if (isset($errors['event_date'])): ?>
          <div class="field-error"><?= e($errors['event_date']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="event_time" class="form-label">Event Time</label>
        <input
          type="text"
          id="event_time"
          name="event_time"
          class="form-control<?= isset($errors['event_time']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['event_time']) ?>"
          placeholder="e.g., 11:30 AM - 2:30 PM"
          required
        >
        <?php if (isset($errors['event_time'])): ?>
          <div class="field-error"><?= e($errors['event_time']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="event_venue" class="form-label">Event Venue / Address</label>
        <input
          type="text"
          id="event_venue"
          name="event_venue"
          class="form-control<?= isset($errors['event_venue']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['event_venue']) ?>"
          placeholder="Complete venue name and address"
          required
        >
        <?php if (isset($errors['event_venue'])): ?>
          <div class="field-error"><?= e($errors['event_venue']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="guest_count" class="form-label">Estimated PAX / Guest Count</label>
        <input
          type="number"
          id="guest_count"
          name="guest_count"
          min="10"
          max="5000"
          placeholder="PAX"
          class="form-control<?= isset($errors['guest_count']) ? ' is-invalid' : '' ?>"
          value="<?= e($old['guest_count']) ?>"
          required
        >
        <?php if (isset($errors['guest_count'])): ?>
          <div class="field-error"><?= e($errors['guest_count']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-group">
      <label for="special_requests" class="form-label">Special Requests / Dietary Notes (Optional)</label>
      <textarea
        id="special_requests"
        name="special_requests"
        rows="3"
        class="form-control"
        placeholder="Allergies, setup preferences, or other notes..."
      ><?= e($old['special_requests']) ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Submit Catering Request</button>
  </section>
</form>

<?php render_public_footer(); ?>
