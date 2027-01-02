<?php
/**
 * Public Multi-Step Guest Booking Wizard (8 Steps)
 * CLIVES Catering Management System
 *
 * No client login or registration required.
 * Displays only one step at a time with Back/Next navigation and session persistence.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catering.php';
require_once __DIR__ . '/../includes/layout.php';

start_secure_session();

$pdo = get_pdo();

const WIZARD_STEPS = [
    1 => 'Introduction',
    2 => 'Classification',
    3 => 'Client Info',
    4 => 'Event Info',
    5 => 'Packages',
    6 => 'Food Selection',
    7 => 'Review',
    8 => 'Confirmation',
];

if (!isset($_SESSION['booking_wizard']) || !is_array($_SESSION['booking_wizard'])) {
    $_SESSION['booking_wizard'] = [
        'max_unlocked_step' => 1,
        'client_classification' => '',
        'government_department' => '',
        'government_office_other' => '',
        'client_full_name' => '',
        'contact_number' => '',
        'gmail_address' => '',
        'event_type' => '',
        'event_description_other' => '',
        'event_date' => '',
        'event_time' => '',
        'event_venue' => '',
        'guest_count' => '50',
        'food_items' => [],
        'package_id' => '',
        'additional_viands' => '0',
        'special_requests' => '',
    ];
}

// Handle "Start Another Booking" reset
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    unset($_SESSION['booking_wizard'], $_SESSION['last_booking_code']);
    redirect('index.php?step=1');
}

$draft = &$_SESSION['booking_wizard'];
$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
if ($step < 1 || $step > 8) {
    $step = 1;
}

$errors = [];

// Handle POST navigation (Start, Back, Next, Confirm & Submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('index.php?step=' . $step);
    }

    $currentStep = (int) ($_POST['current_step'] ?? 1);
    $navAction = (string) ($_POST['nav_action'] ?? 'next');

    // Persist submitted fields from the current step into session draft
    if ($currentStep === 2) {
        $draft['client_classification'] = strtoupper(trim((string) ($_POST['client_classification'] ?? '')));
    } elseif ($currentStep === 3) {
        $draft['client_full_name'] = trim((string) ($_POST['client_full_name'] ?? ''));
        $draft['contact_number'] = trim((string) ($_POST['contact_number'] ?? ''));
        $draft['gmail_address'] = trim((string) ($_POST['gmail_address'] ?? ''));
        if ($draft['client_classification'] === 'GOVERNMENT') {
            $draft['government_department'] = trim((string) ($_POST['government_department'] ?? ''));
            $draft['government_office_other'] = trim((string) ($_POST['government_office_other'] ?? ''));
        }
    } elseif ($currentStep === 4) {
        $draft['event_type'] = trim((string) ($_POST['event_type'] ?? ''));
        $draft['event_description_other'] = trim((string) ($_POST['event_description_other'] ?? ''));
        $draft['event_date'] = trim((string) ($_POST['event_date'] ?? ''));
        $draft['event_time'] = trim((string) ($_POST['event_time'] ?? ''));
        $draft['event_venue'] = trim((string) ($_POST['event_venue'] ?? ''));
    } elseif ($currentStep === 5) {
        $draft['package_id'] = trim((string) ($_POST['package_id'] ?? ''));
        $draft['guest_count'] = trim((string) ($_POST['guest_count'] ?? '50'));
        $draft['additional_viands'] = (string) max(0, min(10, (int) ($_POST['additional_viands'] ?? 0)));
        $draft['special_requests'] = trim((string) ($_POST['special_requests'] ?? ''));
    } elseif ($currentStep === 6) {
        $draft['food_items'] = isset($_POST['food_items']) && is_array($_POST['food_items'])
            ? array_values(array_unique(array_map('intval', $_POST['food_items'])))
            : [];
    }

    // Back button: preserve entered data and return to previous step without blocking
    if ($navAction === 'back') {
        $prevStep = max(1, $currentStep - 1);
        redirect('index.php?step=' . $prevStep);
    }

    // Step 1 -> Step 2
    if ($currentStep === 1) {
        $draft['max_unlocked_step'] = max((int) $draft['max_unlocked_step'], 2);
        redirect('index.php?step=2');
    }

    // Validate Steps 2..6 before advancing
    if ($currentStep >= 2 && $currentStep <= 6) {
        $errors = validate_wizard_step($pdo, $currentStep, $draft);
        if (empty($errors)) {
            $nextStep = $currentStep + 1;
            $draft['max_unlocked_step'] = max((int) $draft['max_unlocked_step'], $nextStep);
            redirect('index.php?step=' . $nextStep);
        }
        $step = $currentStep;
    }

    // Step 7 -> Final Submission -> Step 8
    if ($currentStep === 7 && $navAction === 'submit') {
        $result = create_guest_booking($pdo, $draft);
        if ($result['success']) {
            $_SESSION['last_booking_code'] = $result['booking_code'];
            unset($_SESSION['booking_wizard']);
            redirect('index.php?step=8');
        }
        $errors = $result['errors'];
        set_flash('error', 'Please review your booking details. Some fields need attention.');
        $step = 7;
    }
}

// Guard against jumping ahead to uncompleted steps via URL
if ($step === 8) {
    $confirmedCode = (string) ($_SESSION['last_booking_code'] ?? '');
    $confirmedBooking = $confirmedCode !== '' ? get_booking_by_code($pdo, $confirmedCode) : null;
    if ($confirmedBooking === null) {
        redirect('index.php?step=1');
    }
} else {
    $maxUnlocked = (int) ($draft['max_unlocked_step'] ?? 1);
    if ($step > $maxUnlocked) {
        redirect('index.php?step=' . $maxUnlocked);
    }
}

// Load catalog/packages only for steps that need them
$categories = ($step === 6 || $step === 7) ? get_active_categories($pdo) : [];
$foodItems = ($step === 6 || $step === 7) ? get_available_food_items($pdo) : [];
$packages = ($step === 5 || $step === 7) ? get_active_packages($pdo) : [];

$pageHeadingTitle = $step === 1 ? '' : ('Step ' . $step . ': ' . WIZARD_STEPS[$step]);
render_public_header($pageHeadingTitle, $step === 1);
?>

<?php if ($step > 1): ?>
<!-- Multi-Step Progress Indicator -->
<nav class="wizard-progress" aria-label="Booking Progress">
  <?php foreach (WIZARD_STEPS as $num => $label): ?>
    <?php
      $stateClass = '';
      if ($num < $step) {
          $stateClass = ' is-completed';
      } elseif ($num === $step) {
          $stateClass = ' is-active';
      }
    ?>
    <div class="wizard-step<?= $stateClass ?>">
      <span class="wizard-step-num"><?= $num < $step ? '&#10003;' : $num ?></span>
      <span class="wizard-step-label"><?= e($label) ?></span>
    </div>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if ($step === 1): ?>
  <!-- STEP 1: FULL-SCREEN INTRODUCTION HERO -->
  <section class="intro-hero intro-hero--fullscreen" aria-label="Welcome to CLIVES Catering Services">
    <div class="intro-hero-content">
      <span class="intro-hero-eyebrow">WELCOME TO</span>
      <h1 class="intro-hero-title">Catering Services</h1>
      <form method="post" action="index.php?step=1" style="margin:0;">
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="1">
        <button type="submit" class="intro-hero-cta">Start booking request</button>
      </form>
    </div>
  </section>
<?php else: ?>
<div class="wizard-container">
  <?php if ($step === 2): ?>
    <!-- STEP 2: CLIENT CLASSIFICATION -->
    <section class="card wizard-card">
      <h1 class="card-title">Step 2: Client Classification</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">Select the category that best describes your booking.</p>

      <?php if (isset($errors['client_classification'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['client_classification']) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php?step=2" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="2">

        <div class="classification-grid" role="radiogroup" aria-label="Client Classification">
          <label class="choice-card<?= $draft['client_classification'] === 'GOVERNMENT' ? ' is-selected' : '' ?>" data-classification="GOVERNMENT">
            <input type="radio" name="client_classification" value="GOVERNMENT" <?= $draft['client_classification'] === 'GOVERNMENT' ? 'checked' : '' ?>>
            <span class="choice-card-title">Government</span>
            <span class="choice-card-desc">For BIR, PGO, PHO, DepEd, BJMP, and other government offices or agencies.</span>
          </label>

          <label class="choice-card<?= $draft['client_classification'] === 'NON_GOVERNMENT' ? ' is-selected' : '' ?>" data-classification="NON_GOVERNMENT">
            <input type="radio" name="client_classification" value="NON_GOVERNMENT" <?= $draft['client_classification'] === 'NON_GOVERNMENT' ? 'checked' : '' ?>>
            <span class="choice-card-title">Non-Government</span>
            <span class="choice-card-desc">For weddings, birthdays, reunions, private parties, and corporate events.</span>
          </label>
        </div>

        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline">&larr; Back</button>
          <button type="submit" name="nav_action" value="next" class="btn btn-primary">Next &rarr;</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 3): ?>
    <!-- STEP 3: CLIENT INFORMATION -->
    <section class="card wizard-card">
      <h1 class="card-title">Step 3: Client Information</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">
        Provide your contact details<?= $draft['client_classification'] === 'GOVERNMENT' ? ' and government office information' : '' ?>.
      </p>

      <form method="post" action="index.php?step=3" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="3">

        <?php if ($draft['client_classification'] === 'GOVERNMENT'): ?>
          <div class="form-grid-2">
            <div class="form-group">
              <label for="government_department" class="form-label">Government Department</label>
              <select id="government_department" name="government_department" class="form-control<?= isset($errors['government_department']) ? ' is-invalid' : '' ?>" required>
                <option value="">-- Select Department --</option>
                <?php foreach (GOVERNMENT_DEPARTMENTS as $dept): ?>
                  <option value="<?= e($dept) ?>" <?= $draft['government_department'] === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['government_department'])): ?>
                <div class="field-error"><?= e($errors['government_department']) ?></div>
              <?php endif; ?>
            </div>

            <div id="gov-other-wrap" class="form-group<?= $draft['government_department'] === 'Other' ? '' : ' is-hidden' ?>">
              <label for="government_office_other" class="form-label">Government Office Name</label>
              <input
                type="text"
                id="government_office_other"
                name="government_office_other"
                class="form-control<?= isset($errors['government_office_other']) ? ' is-invalid' : '' ?>"
                value="<?= e($draft['government_office_other']) ?>"
                placeholder="Enter government office name"
              >
              <?php if (isset($errors['government_office_other'])): ?>
                <div class="field-error"><?= e($errors['government_office_other']) ?></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="form-group">
          <label for="client_full_name" class="form-label">Full Name</label>
          <input
            type="text"
            id="client_full_name"
            name="client_full_name"
            class="form-control<?= isset($errors['client_full_name']) ? ' is-invalid' : '' ?>"
            value="<?= e($draft['client_full_name']) ?>"
            placeholder="Juan Dela Cruz"
            required
          >
          <?php if (isset($errors['client_full_name'])): ?>
            <div class="field-error"><?= e($errors['client_full_name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="contact_number" class="form-label">Contact Number</label>
            <input
              type="tel"
              id="contact_number"
              name="contact_number"
              class="form-control<?= isset($errors['contact_number']) ? ' is-invalid' : '' ?>"
              value="<?= e($draft['contact_number']) ?>"
              placeholder="+63 912 345 6789"
              required
            >
            <?php if (isset($errors['contact_number'])): ?>
              <div class="field-error"><?= e($errors['contact_number']) ?></div>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="gmail_address" class="form-label">Email Address</label>
            <input
              type="email"
              id="gmail_address"
              name="gmail_address"
              class="form-control<?= isset($errors['gmail_address']) ? ' is-invalid' : '' ?>"
              value="<?= e($draft['gmail_address']) ?>"
              placeholder="yourname@gmail.com"
              required
            >
            <?php if (isset($errors['gmail_address'])): ?>
              <div class="field-error"><?= e($errors['gmail_address']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline" formnovalidate>&larr; Back</button>
          <button type="submit" name="nav_action" value="next" class="btn btn-primary">Next &rarr;</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 4): ?>
    <!-- STEP 4: EVENT INFORMATION -->
    <section class="card wizard-card">
      <h1 class="card-title">Step 4: Event Information</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">Tell us when and where your event will take place.</p>

      <form method="post" action="index.php?step=4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="4">

        <div class="form-grid-2">
          <div class="form-group">
            <label for="event_type" class="form-label">Event Type<?= $draft['client_classification'] === 'GOVERNMENT' ? ' (Optional)' : '' ?></label>
            <?php if ($draft['client_classification'] === 'NON_GOVERNMENT'): ?>
              <select id="event_type" name="event_type" class="form-control<?= isset($errors['event_type']) ? ' is-invalid' : '' ?>" required>
                <option value="">-- Select Event Type --</option>
                <?php foreach (NON_GOVERNMENT_EVENT_TYPES as $type): ?>
                  <option value="<?= e($type) ?>" <?= $draft['event_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['event_type'])): ?>
                <div class="field-error"><?= e($errors['event_type']) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <input
                type="text"
                id="event_type"
                name="event_type"
                class="form-control"
                value="<?= e($draft['event_type']) ?>"
                placeholder="e.g., Seminar, Conference, General Assembly"
              >
            <?php endif; ?>
          </div>

          <div id="event-other-wrap" class="form-group<?= ($draft['client_classification'] === 'NON_GOVERNMENT' && $draft['event_type'] === 'Other') ? '' : ' is-hidden' ?>">
            <label for="event_description_other" class="form-label">Event Description</label>
            <input
              type="text"
              id="event_description_other"
              name="event_description_other"
              class="form-control<?= isset($errors['event_description_other']) ? ' is-invalid' : '' ?>"
              value="<?= e($draft['event_description_other']) ?>"
              placeholder="Describe your event"
            >
            <?php if (isset($errors['event_description_other'])): ?>
              <div class="field-error"><?= e($errors['event_description_other']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="event_date" class="form-label">Event Date</label>
            <input
              type="date"
              id="event_date"
              name="event_date"
              class="form-control<?= isset($errors['event_date']) ? ' is-invalid' : '' ?>"
              value="<?= e($draft['event_date']) ?>"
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
              value="<?= e($draft['event_time']) ?>"
              placeholder="e.g., 11:30 AM - 2:30 PM"
              required
            >
            <?php if (isset($errors['event_time'])): ?>
              <div class="field-error"><?= e($errors['event_time']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group">
          <label for="event_venue" class="form-label">Event Venue / Address</label>
          <input
            type="text"
            id="event_venue"
            name="event_venue"
            class="form-control<?= isset($errors['event_venue']) ? ' is-invalid' : '' ?>"
            value="<?= e($draft['event_venue']) ?>"
            placeholder="Complete venue name and address"
            required
          >
          <?php if (isset($errors['event_venue'])): ?>
            <div class="field-error"><?= e($errors['event_venue']) ?></div>
          <?php endif; ?>
        </div>

        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline" formnovalidate>&larr; Back</button>
          <button type="submit" name="nav_action" value="next" class="btn btn-primary">Next: Packages &rarr;</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 5): ?>
    <!-- STEP 5: CATERING PACKAGE SELECTION & PRICE COMPUTATION -->
    <?php
      $guests = max(10, (int) $draft['guest_count']);
      $selectedPkgId = $draft['package_id'] !== '' ? (int) $draft['package_id'] : null;
      $addViands = max(0, (int) $draft['additional_viands']);
      $pricing = compute_booking_pricing($pdo, $selectedPkgId, $guests, $addViands);
    ?>
    <section class="card wizard-card">
      <h1 class="card-title">Step 5: Catering Package Selection</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">
        Choose Package A or Package B, enter your number of guests (PAX), and add optional extra viands for automatic price computation.
      </p>

      <?php if (isset($errors['package_id'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['package_id']) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php?step=5" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="5">

        <div class="packages-grid" role="radiogroup" aria-label="Catering Packages">
          <?php foreach ($packages as $pkg): ?>
            <?php $isSel = (string) $pkg['package_id'] === (string) $draft['package_id']; ?>
            <label class="package-card<?= $isSel ? ' is-selected' : '' ?>">
              <input
                type="radio"
                name="package_id"
                value="<?= (int) $pkg['package_id'] ?>"
                data-price="<?= e((string) $pkg['price_per_head']) ?>"
                data-package-name="<?= e($pkg['name']) ?>"
                <?= $isSel ? 'checked' : '' ?>
              >
              <span class="choice-card-title"><?= e($pkg['name']) ?></span>
              <span class="package-price">&#8369;<?= number_format((float) $pkg['price_per_head'], 2) ?> / head</span>
              <span class="choice-card-desc">
                <?= e($pkg['description']) ?> (Min. <?= (int) $pkg['min_guests'] ?> PAX, up to <?= (int) $pkg['max_dishes'] ?> viands)
              </span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="form-grid-2">
          <div>
            <div class="form-group">
              <label for="guest_count" class="form-label">Number of Guests (PAX)</label>
              <input
                type="number"
                id="guest_count"
                name="guest_count"
                min="10"
                max="5000"
                class="form-control<?= isset($errors['guest_count']) ? ' is-invalid' : '' ?>"
                value="<?= e($draft['guest_count']) ?>"
                required
              >
              <?php if (isset($errors['guest_count'])): ?>
                <div class="field-error"><?= e($errors['guest_count']) ?></div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="additional_viands" class="form-label">Additional Viands (+&#8369;<?= number_format(ADDITIONAL_VIAND_RATE_PER_HEAD, 2) ?> / head each)</label>
              <input
                type="number"
                id="additional_viands"
                name="additional_viands"
                min="0"
                max="10"
                class="form-control"
                value="<?= e($draft['additional_viands']) ?>"
                data-viand-rate="<?= e((string) ADDITIONAL_VIAND_RATE_PER_HEAD) ?>"
              >
            </div>
          </div>

          <div class="price-summary-box" id="live-price-box" style="align-self:start;">
            <div class="price-row"><span>Guests:</span> <strong id="calc-guests"><?= $guests ?> PAX</strong></div>
            <div class="price-row"><span>Base Package:</span> <strong id="calc-base">&#8369;<?= number_format($pricing['base_total'], 2) ?></strong></div>
            <div class="price-row"><span>Additional Viands:</span> <strong id="calc-viands">&#8369;<?= number_format($pricing['viands_total'], 2) ?></strong></div>
            <div class="price-row price-row--total"><span>Estimated Total:</span> <strong id="calc-total">&#8369;<?= number_format($pricing['grand_total'], 2) ?></strong></div>
          </div>
        </div>

        <div class="form-group" style="margin-top:1rem;">
          <label for="special_requests" class="form-label">Special Requests / Dietary Notes (Optional)</label>
          <textarea id="special_requests" name="special_requests" rows="3" class="form-control" placeholder="Allergies, setup preferences, or special instructions..."><?= e($draft['special_requests']) ?></textarea>
        </div>

        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline" formnovalidate>&larr; Back</button>
          <button type="submit" name="nav_action" value="next" class="btn btn-primary">Next: Food Selection &rarr;</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 6): ?>
    <!-- STEP 6: FOOD SELECTION (ALL 7 CATEGORIES, VALIDATED AGAINST PACKAGE) -->
    <?php $dishLimit = get_allowed_dish_limit($pdo, $draft); ?>
    <section class="card wizard-card">
      <h1 class="card-title">Step 6: Official CLIVES Food Selection</h1>

      <div class="selection-summary-bar" id="food-limit-bar" data-max-dishes="<?= $dishLimit ? (int) $dishLimit['total_allowed'] : 0 ?>">
        <span>
          <?php if ($dishLimit !== null): ?>
            <strong><?= e($dishLimit['package_name']) ?></strong> allows up to <strong><?= (int) $dishLimit['total_allowed'] ?></strong> dishes
            (<?= (int) $dishLimit['max_dishes'] ?> included<?= $dishLimit['additional_viands'] > 0 ? ' + ' . (int) $dishLimit['additional_viands'] . ' additional' : '' ?>).
          <?php else: ?>
            Browse all 7 CLIVES categories and select the dishes for your event.
          <?php endif; ?>
        </span>
        <strong>
          Selected Dishes: <span id="selected-dish-count"><?= count($draft['food_items']) ?></span><?= $dishLimit ? ' / ' . (int) $dishLimit['total_allowed'] : '' ?>
        </strong>
      </div>
      <div id="dish-limit-warning" class="alert alert-error is-hidden" role="alert"></div>

      <?php if (isset($errors['food_items'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['food_items']) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php?step=6" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="6">

        <div class="category-tabs" role="tablist" aria-label="Food Categories">
          <button type="button" class="category-tab is-active" data-category="all" role="tab" aria-selected="true">All (7)</button>
          <?php foreach ($categories as $cat): ?>
            <button type="button" class="category-tab" data-category="<?= (int) $cat['category_id'] ?>" role="tab" aria-selected="false">
              <?= e($cat['name']) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="food-grid" style="margin-bottom:1.5rem;">
          <?php foreach ($foodItems as $item): ?>
            <?php $checked = in_array((int) $item['item_id'], $draft['food_items'], true); ?>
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

        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline" formnovalidate>&larr; Back</button>
          <button type="submit" name="nav_action" value="next" class="btn btn-primary">Review Booking &rarr;</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 7): ?>
    <!-- STEP 7: BOOKING REVIEW -->
    <?php
      $guests = (int) $draft['guest_count'];
      $pkgId = $draft['package_id'] !== '' ? (int) $draft['package_id'] : null;
      $addViands = (int) $draft['additional_viands'];
      $pricing = compute_booking_pricing($pdo, $pkgId, $guests, $addViands);
      $selectedDishMap = array_flip($draft['food_items']);
      $selectedDishes = array_filter($foodItems, static fn (array $it): bool => isset($selectedDishMap[(int) $it['item_id']]));
    ?>
    <section class="card wizard-card">
      <h1 class="card-title">Step 7: Booking Review</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">Please review all your entered details before final submission.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
          <?php foreach ($errors as $errMsg): ?>
            <div><?= e($errMsg) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="dashboard-grid" style="margin-bottom:1.25rem;">
        <div class="review-box">
          <div class="review-box-head">
            <strong>Client Details</strong>
            <a href="index.php?step=3">Edit</a>
          </div>
          <p><strong>Classification:</strong> <?= $draft['client_classification'] === 'GOVERNMENT' ? 'Government' : 'Non-Government' ?></p>
          <?php if ($draft['client_classification'] === 'GOVERNMENT'): ?>
            <p><strong>Department / Office:</strong> <?= e($draft['government_department'] === 'Other' ? $draft['government_office_other'] : $draft['government_department']) ?></p>
          <?php endif; ?>
          <p><strong>Full Name:</strong> <?= e($draft['client_full_name']) ?></p>
          <p><strong>Contact:</strong> <?= e($draft['contact_number']) ?></p>
          <p><strong>Email:</strong> <?= e($draft['gmail_address']) ?></p>
        </div>

        <div class="review-box">
          <div class="review-box-head">
            <strong>Event Details</strong>
            <a href="index.php?step=4">Edit</a>
          </div>
          <p><strong>Event Type:</strong> <?= e($draft['event_type'] === 'Other' ? $draft['event_description_other'] : ($draft['event_type'] ?: 'Government Function')) ?></p>
          <p><strong>Date &amp; Time:</strong> <?= e($draft['event_date']) ?> (<?= e($draft['event_time']) ?>)</p>
          <p><strong>Venue:</strong> <?= e($draft['event_venue']) ?></p>
          <p><strong>Guests:</strong> <?= $guests ?> PAX</p>
        </div>
      </div>

      <div class="dashboard-grid" style="margin-bottom:1.25rem;">
        <div class="review-box">
          <div class="review-box-head">
            <strong>Package &amp; Computed Total</strong>
            <a href="index.php?step=5">Edit</a>
          </div>
          <p><strong>Package:</strong> <?= e($pricing['package']['name'] ?? 'None') ?></p>
          <p><strong>Base Amount:</strong> &#8369;<?= number_format($pricing['base_total'], 2) ?></p>
          <p><strong>Additional Viands:</strong> <?= $addViands ?> (&#8369;<?= number_format($pricing['viands_total'], 2) ?>)</p>
          <p style="font-size:1.1rem; color:var(--clives-maroon);"><strong>Estimated Total: &#8369;<?= number_format($pricing['grand_total'], 2) ?></strong></p>
          <?php if ($draft['special_requests'] !== ''): ?>
            <p><strong>Notes:</strong> <?= e($draft['special_requests']) ?></p>
          <?php endif; ?>
        </div>

        <div class="review-box">
          <div class="review-box-head">
            <strong>Selected Dishes (<?= count($selectedDishes) ?>)</strong>
            <a href="index.php?step=6">Edit</a>
          </div>
          <ul style="margin:0; padding-left:1.2rem;">
            <?php foreach ($selectedDishes as $sd): ?>
              <li><?= e($sd['name']) ?> <span class="auth-subtitle">(<?= e($sd['category_name']) ?>)</span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <form method="post" action="index.php?step=7">
        <?= csrf_field() ?>
        <input type="hidden" name="current_step" value="7">
        <div class="wizard-actions">
          <button type="submit" name="nav_action" value="back" class="btn btn-outline">&larr; Back</button>
          <button type="submit" name="nav_action" value="submit" class="btn btn-primary">Confirm &amp; Submit Booking</button>
        </div>
      </form>
    </section>

  <?php elseif ($step === 8): ?>
    <!-- STEP 8: BOOKING SUBMISSION CONFIRMATION -->
    <section class="card wizard-card">
      <div class="alert alert-success" role="status">
        Your catering request has been submitted! Reference Number: <strong><?= e($confirmedBooking['booking_code']) ?></strong>
      </div>

      <h1 class="card-title">Step 8: Booking Confirmed</h1>
      <p class="auth-subtitle" style="margin-bottom:1.25rem;">
        Thank you for choosing CLIVES Catering. Please save your booking reference number for follow-ups.
      </p>

      <div class="form-grid-2" style="margin-bottom:1.25rem;">
        <div>
          <p><strong>Client:</strong> <?= e($confirmedBooking['client_full_name']) ?></p>
          <p><strong>Contact:</strong> <?= e($confirmedBooking['contact_number']) ?></p>
          <p><strong>Email:</strong> <?= e($confirmedBooking['gmail_address']) ?></p>
          <p><strong>Event Date &amp; Time:</strong> <?= e($confirmedBooking['event_date']) ?> (<?= e($confirmedBooking['event_time']) ?>)</p>
          <p><strong>Venue:</strong> <?= e($confirmedBooking['event_venue']) ?></p>
        </div>
        <div>
          <p><strong>Guests:</strong> <?= (int) $confirmedBooking['guest_count'] ?> PAX</p>
          <p><strong>Package:</strong> <?= e($confirmedBooking['package_name'] ?? 'Custom') ?></p>
          <p><strong>Additional Viands:</strong> <?= (int) ($confirmedBooking['additional_viands'] ?? 0) ?></p>
          <p><strong>Estimated Total:</strong> &#8369;<?= number_format((float) $confirmedBooking['total_amount'], 2) ?></p>
          <p><strong>Status:</strong> Pending Administrator Review</p>
        </div>
      </div>

      <a href="index.php?reset=1" class="btn btn-primary">Start Another Booking Request</a>
    </section>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php render_public_footer($step === 1); ?>
