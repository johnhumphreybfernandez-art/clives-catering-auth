<?php
/**
 * Automated Verification Suite for CLIVES Catering Management System
 * Uses an in-memory SQLite PDO database mirroring the MySQL schema.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catering.php';
require_once __DIR__ . '/../includes/pdf_generator.php';

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    fwrite(STDOUT, "PASS: {$message}\n");
}

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDOUT, "SKIP: pdo_sqlite driver not enabled; skipping DB logic tests.\n");
    exit(0);
}

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec("
    CREATE TABLE users (
        user_id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        contact_number TEXT NOT NULL,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'ADMIN',
        account_status TEXT NOT NULL DEFAULT 'ACTIVE',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE password_resets (
        reset_id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        token_hash TEXT NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE remember_tokens (
        token_id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        selector TEXT NOT NULL UNIQUE,
        validator_hash TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE food_categories (
        category_id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        description TEXT NULL,
        display_order INTEGER NOT NULL DEFAULT 1,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE food_items (
        item_id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        description TEXT NULL,
        is_available INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE catering_packages (
        package_id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        description TEXT NOT NULL,
        min_guests INTEGER NOT NULL DEFAULT 30,
        price_per_head REAL NOT NULL DEFAULT 0,
        max_dishes INTEGER NOT NULL DEFAULT 4,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE bookings (
        booking_id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_code TEXT NOT NULL UNIQUE,
        client_classification TEXT NOT NULL,
        government_department TEXT NULL,
        government_office_other TEXT NULL,
        event_type TEXT NULL,
        event_description_other TEXT NULL,
        client_full_name TEXT NOT NULL,
        contact_number TEXT NOT NULL,
        gmail_address TEXT NOT NULL,
        event_date TEXT NOT NULL,
        event_time TEXT NOT NULL,
        event_venue TEXT NOT NULL,
        guest_count INTEGER NOT NULL,
        package_id INTEGER NULL,
        additional_viands INTEGER NOT NULL DEFAULT 0,
        total_amount REAL NOT NULL DEFAULT 0,
        amount_paid REAL NOT NULL DEFAULT 0,
        payment_status TEXT NOT NULL DEFAULT 'UNPAID',
        special_requests TEXT NULL,
        booking_status TEXT NOT NULL DEFAULT 'PENDING',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE booking_items (
        booking_item_id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_id INTEGER NOT NULL,
        item_id INTEGER NOT NULL
    );
    CREATE TABLE payments (
        payment_id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_id INTEGER NOT NULL,
        amount REAL NOT NULL,
        payment_method TEXT NOT NULL DEFAULT 'Cash',
        reference_no TEXT NULL,
        notes TEXT NULL,
        recorded_by INTEGER NULL,
        paid_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// Seed Chicken category & 7 official dishes + 1 package
$pdo->exec("INSERT INTO food_categories (name, display_order, is_active) VALUES ('CHICKEN', 1, 1)");
$pdo->exec("INSERT INTO food_items (category_id, name, is_available) VALUES
    (1, 'Chicken Cordon Bleu', 1),
    (1, 'Chicken Parmesan', 1),
    (1, 'Buttered Chicken', 1),
    (1, 'Garlic Chicken', 1),
    (1, 'Curried Chicken with Sweet or Spicy Chutney', 1),
    (1, 'Chicken Caldereta', 1),
    (1, 'Chicken Lollipop', 1)
");
$pdo->exec("INSERT INTO catering_packages (name, description, min_guests, price_per_head, max_dishes, is_active) VALUES ('Executive Banquet', 'Full course', 50, 480.00, 5, 1)");

// 1. Admin Creation & Login
$adminRes = admin_create_admin_user($pdo, [
    'full_name' => 'Clives Admin',
    'email' => 'admin@clivescatering.com',
    'contact_number' => '+63 912 345 6789',
    'password' => 'AdminPass!2026',
]);
assert_true($adminRes['success'] === true, 'Admin account creation succeeds');

$badLogin = attempt_admin_login($pdo, 'admin@clivescatering.com', 'WrongPass!1');
assert_true($badLogin['success'] === false, 'Invalid admin password is rejected');

$goodLogin = attempt_admin_login($pdo, 'admin@clivescatering.com', 'AdminPass!2026');
assert_true($goodLogin['success'] === true && $goodLogin['user']['role'] === 'ADMIN', 'Valid admin login succeeds');

// 2. CSRF Verification
$token = csrf_token();
assert_true(verify_csrf_token($token) === true, 'Valid CSRF token verifies');
assert_true(verify_csrf_token('bad-token') === false, 'Invalid CSRF token is rejected');

// 3. Password Reset Token Flow
$resetToken = create_password_reset($pdo, 'admin@clivescatering.com');
assert_true($resetToken !== null && strlen($resetToken) === 64, 'Admin reset token generated');
$resetRes = reset_password_with_token($pdo, $resetToken, 'NewAdmin!2026', 'NewAdmin!2026');
assert_true($resetRes['success'] === true, 'Admin password reset succeeds');
assert_true(verify_reset_token($pdo, $resetToken) === null, 'Used reset token cannot be reused');

// 4. Food Catalog Queries
$cats = get_active_categories($pdo);
$items = get_available_food_items($pdo);
assert_true(count($cats) === 1 && $cats[0]['name'] === 'CHICKEN', 'CHICKEN category loaded');
assert_true(count($items) === 7, 'All 7 official CLIVES chicken dishes loaded');

// 5. Guest Booking — Government ("Other" department)
$govBooking = create_guest_booking($pdo, [
    'client_classification' => 'GOVERNMENT',
    'government_department' => 'Other',
    'government_office_other' => 'Provincial Engineering Office',
    'client_full_name' => 'Elena Reyes',
    'contact_number' => '+63 917 555 0101',
    'gmail_address' => 'elena.reyes@gmail.com',
    'event_date' => '2027-02-15',
    'event_time' => '12:00 PM',
    'event_venue' => 'Provincial Capitol Hall',
    'guest_count' => 80,
    'package_id' => 1,
    'food_items' => [1, 3, 7],
]);
assert_true($govBooking['success'] === true && str_starts_with($govBooking['booking_code'], 'CLV-'), 'Government guest booking succeeds without login');

$savedGov = get_booking_by_code($pdo, $govBooking['booking_code']);
assert_true($savedGov !== null && count($savedGov['items']) === 3, 'Saved booking includes all 3 selected dishes');

// 6. Guest Booking — Non-Government ("Wedding")
$nonGovBooking = create_guest_booking($pdo, [
    'client_classification' => 'NON_GOVERNMENT',
    'event_type' => 'Wedding',
    'client_full_name' => 'Marco Cruz',
    'contact_number' => '+63 918 555 0202',
    'gmail_address' => 'marco.cruz@gmail.com',
    'event_date' => '2027-03-20',
    'event_time' => '6:00 PM',
    'event_venue' => 'Garden Pavilion',
    'guest_count' => 120,
    'food_items' => [2, 6],
]);
assert_true($nonGovBooking['success'] === true, 'Non-government Wedding booking succeeds without login');

// 7. Validation check: missing dishes must fail
$invalidBooking = create_guest_booking($pdo, [
    'client_classification' => 'GOVERNMENT',
    'government_department' => 'BIR',
    'client_full_name' => 'Test User',
    'contact_number' => '+63 917 111 2222',
    'gmail_address' => 'test@gmail.com',
    'event_date' => '2027-04-01',
    'event_time' => '1:00 PM',
    'event_venue' => 'Office',
    'guest_count' => 30,
    'food_items' => [],
]);
assert_true($invalidBooking['success'] === false && isset($invalidBooking['errors']['food_items']), 'Booking without selected dishes is rejected');

// 8. Admin Booking Management, Status, Payments & Dashboard Metrics
$govList = get_bookings_by_classification($pdo, 'GOVERNMENT');
$nonGovList = get_bookings_by_classification($pdo, 'NON_GOVERNMENT');
assert_true(count($govList) === 1 && count($nonGovList) === 1, 'Government and Non-Government bookings separated');
assert_true($govList[0]['booking_status'] === 'PENDING' && $govList[0]['payment_status'] === 'UNPAID', 'New booking defaults to PENDING and UNPAID');

$approveRes = update_booking_status($pdo, (int) $govList[0]['booking_id'], 'APPROVED');
assert_true($approveRes['success'] === true, 'Admin approves Government booking');

// Partial payment (total = 80 * 480 = 38400)
$pay1 = record_booking_payment($pdo, (int) $govList[0]['booking_id'], 10000.00, 'Cash', 'OR-101', 'Downpayment', 1);
$afterPay1 = get_booking_by_id($pdo, (int) $govList[0]['booking_id']);
assert_true($pay1['success'] === true && $afterPay1['payment_status'] === 'PARTIALLY_PAID', 'Partial payment updates status to PARTIALLY_PAID');

// Full settlement
$pay2 = record_booking_payment($pdo, (int) $govList[0]['booking_id'], 28400.00, 'Bank Transfer', 'OR-102', 'Final balance', 1);
$afterPay2 = get_booking_by_id($pdo, (int) $govList[0]['booking_id']);
assert_true($pay2['success'] === true && $afterPay2['payment_status'] === 'FULLY_PAID', 'Full payment updates status to FULLY_PAID');

$metrics = get_dashboard_metrics($pdo);
assert_true($metrics['total_bookings'] === 2 && $metrics['pending_requests'] === 1 && $metrics['confirmed_events'] === 1 && $metrics['total_revenue'] === 38400.00, 'Dashboard metrics reflect live database totals');

// 9. Official Government Booking PDF Generator
$pdfBytes = generate_government_booking_pdf($afterPay2, __DIR__ . '/../public/assets/img/clives-logo.jpg');
assert_true(str_starts_with($pdfBytes, '%PDF-1.4') && str_contains($pdfBytes, 'Clives Foods and Catering Services') && str_contains($pdfBytes, 'SHERIZ B. FERNANDEZ'), 'Government booking PDF generates valid PDF-1.4 with official layout');

// 10. Wizard Step Validation & Additional Viands Pricing
$step2Err = validate_wizard_step($pdo, 2, ['client_classification' => '']);
assert_true(isset($step2Err['client_classification']), 'Wizard Step 2 requires client classification');

$step3Ok = validate_wizard_step($pdo, 3, [
    'client_classification' => 'GOVERNMENT',
    'government_department' => 'BIR',
    'client_full_name' => 'Ana Santos',
    'contact_number' => '+63 917 888 9999',
    'gmail_address' => 'ana.santos@gmail.com',
]);
assert_true(empty($step3Ok), 'Wizard Step 3 validates Government client info');

$pricing = compute_booking_pricing($pdo, 1, 50, 2);
assert_true($pricing['grand_total'] === 29000.00, 'Automatic package + additional viands pricing computes accurately');

$overLimitErr = validate_wizard_step($pdo, 6, [
    'package_id' => 1, // Executive Banquet has max_dishes = 5
    'additional_viands' => 0,
    'food_items' => [1, 2, 3, 4, 5, 6],
]);
assert_true(isset($overLimitErr['food_items']), 'Food selection rejects exceeding package dish limit');

fwrite(STDOUT, "\nAll CLIVES Catering verification checks passed.\n");
