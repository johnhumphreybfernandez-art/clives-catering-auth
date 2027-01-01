<?php
/**
 * Catering Catalog, Packages, and Guest Booking Business Logic
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

const GOVERNMENT_DEPARTMENTS = ['BIR', 'PGO', 'PHO', 'DepEd', 'BJMP', 'Other'];

const NON_GOVERNMENT_EVENT_TYPES = [
    'Birthday',
    'Wedding',
    'Anniversary',
    'Baptism',
    'Reunion',
    'Private party',
    'Corporate event',
    'Other',
];

/**
 * Fetch active food categories ordered by display_order.
 */
function get_active_categories(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT category_id, name, description, display_order
         FROM food_categories
         WHERE is_active = 1
         ORDER BY display_order ASC, name ASC'
    );
    return $stmt->fetchAll();
}

/**
 * Fetch available food items joined with their category.
 */
function get_available_food_items(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT fi.item_id, fi.category_id, fi.name, fi.description, fc.name AS category_name
         FROM food_items fi
         INNER JOIN food_categories fc ON fc.category_id = fi.category_id
         WHERE fi.is_available = 1 AND fc.is_active = 1
         ORDER BY fc.display_order ASC, fi.name ASC'
    );
    return $stmt->fetchAll();
}

/**
 * Fetch active catering packages.
 */
function get_active_packages(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT package_id, name, description, min_guests, price_per_head, max_dishes
         FROM catering_packages
         WHERE is_active = 1
         ORDER BY price_per_head ASC'
    );
    return $stmt->fetchAll();
}

/**
 * Validate and create a guest catering booking (no account required).
 * Returns ['success' => bool, 'errors' => array, 'booking_code' => ?string].
 */
function create_guest_booking(PDO $pdo, array $input): array
{
    $classification = strtoupper(trim((string) ($input['client_classification'] ?? '')));
    $govDept = trim((string) ($input['government_department'] ?? ''));
    $govOfficeOther = trim((string) ($input['government_office_other'] ?? ''));
    $eventType = trim((string) ($input['event_type'] ?? ''));
    $eventDescOther = trim((string) ($input['event_description_other'] ?? ''));

    $fullName = trim((string) ($input['client_full_name'] ?? ''));
    $contactNumber = trim((string) ($input['contact_number'] ?? ''));
    $gmailAddress = strtolower(trim((string) ($input['gmail_address'] ?? '')));
    $eventDate = trim((string) ($input['event_date'] ?? ''));
    $eventTime = trim((string) ($input['event_time'] ?? ''));
    $eventVenue = trim((string) ($input['event_venue'] ?? ''));
    $guestCount = (int) ($input['guest_count'] ?? 0);
    $packageId = isset($input['package_id']) && $input['package_id'] !== '' ? (int) $input['package_id'] : null;
    $specialRequests = trim((string) ($input['special_requests'] ?? ''));

    $selectedItems = isset($input['food_items']) && is_array($input['food_items'])
        ? array_values(array_unique(array_map('intval', $input['food_items'])))
        : [];
    $selectedItems = array_filter($selectedItems, static fn (int $id): bool => $id > 0);

    $errors = [];

    if (!in_array($classification, ['GOVERNMENT', 'NON_GOVERNMENT'], true)) {
        $errors['client_classification'] = 'Please select whether this booking is for a Government or Non-government client.';
    }

    if ($classification === 'GOVERNMENT') {
        if (!in_array($govDept, GOVERNMENT_DEPARTMENTS, true)) {
            $errors['government_department'] = 'Please select a government department.';
        } elseif ($govDept === 'Other' && mb_strlen($govOfficeOther) < 2) {
            $errors['government_office_other'] = 'Please enter the government office name.';
        }
        $eventType = null;
        $eventDescOther = null;
    } elseif ($classification === 'NON_GOVERNMENT') {
        if (!in_array($eventType, NON_GOVERNMENT_EVENT_TYPES, true)) {
            $errors['event_type'] = 'Please select an event type.';
        } elseif ($eventType === 'Other' && mb_strlen($eventDescOther) < 2) {
            $errors['event_description_other'] = 'Please enter a brief description of your event.';
        }
        $govDept = null;
        $govOfficeOther = null;
    }

    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        $errors['client_full_name'] = 'Please enter your full name (2 to 120 characters).';
    }

    if ($contactNumber === '' || !is_valid_phone($contactNumber)) {
        $errors['contact_number'] = 'Please enter a valid contact number (7 to 15 digits).';
    }

    if ($gmailAddress === '' || !is_valid_email($gmailAddress)) {
        $errors['gmail_address'] = 'Please enter a valid Gmail or email address.';
    }

    if ($eventDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
        $errors['event_date'] = 'Please select a valid event date.';
    }

    if ($eventTime === '' || mb_strlen($eventTime) > 30) {
        $errors['event_time'] = 'Please specify the event time.';
    }

    if ($eventVenue === '' || mb_strlen($eventVenue) < 3 || mb_strlen($eventVenue) > 255) {
        $errors['event_venue'] = 'Please enter the event venue or address.';
    }

    if ($guestCount < 10 || $guestCount > 5000) {
        $errors['guest_count'] = 'Guest count must be between 10 and 5,000.';
    }

    if (empty($selectedItems)) {
        $errors['food_items'] = 'Please select at least one dish from the CLIVES Food Catalog.';
    }

    $totalAmount = 0.00;
    if ($packageId !== null) {
        $pkgCheck = $pdo->prepare(
            'SELECT package_id, name, min_guests, price_per_head
             FROM catering_packages
             WHERE package_id = :id AND is_active = 1
             LIMIT 1'
        );
        $pkgCheck->execute([':id' => $packageId]);
        $pkgRow = $pkgCheck->fetch();
        if (!$pkgRow) {
            $errors['package_id'] = 'The selected package is no longer available.';
        } else {
            $minGuests = (int) $pkgRow['min_guests'];
            if ($guestCount < $minGuests) {
                $errors['guest_count'] = sprintf(
                    '%s requires at least %s PAX.',
                    (string) $pkgRow['name'],
                    number_format($minGuests)
                );
            }
            $totalAmount = round((float) $pkgRow['price_per_head'] * $guestCount, 2);
        }
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors, 'booking_code' => null];
    }

    $bookingCode = 'CLV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO bookings (
                booking_code, client_classification, government_department, government_office_other,
                event_type, event_description_other, client_full_name, contact_number, gmail_address,
                event_date, event_time, event_venue, guest_count, package_id, total_amount,
                amount_paid, payment_status, special_requests, booking_status
             ) VALUES (
                :booking_code, :client_classification, :government_department, :government_office_other,
                :event_type, :event_description_other, :client_full_name, :contact_number, :gmail_address,
                :event_date, :event_time, :event_venue, :guest_count, :package_id, :total_amount,
                :amount_paid, :payment_status, :special_requests, :booking_status
             )'
        );
        $stmt->execute([
            ':booking_code' => $bookingCode,
            ':client_classification' => $classification,
            ':government_department' => $govDept,
            ':government_office_other' => $govDept === 'Other' ? $govOfficeOther : null,
            ':event_type' => $eventType,
            ':event_description_other' => $eventType === 'Other' ? $eventDescOther : null,
            ':client_full_name' => $fullName,
            ':contact_number' => $contactNumber,
            ':gmail_address' => $gmailAddress,
            ':event_date' => $eventDate,
            ':event_time' => $eventTime,
            ':event_venue' => $eventVenue,
            ':guest_count' => $guestCount,
            ':package_id' => $packageId,
            ':total_amount' => $totalAmount,
            ':amount_paid' => 0.00,
            ':payment_status' => 'UNPAID',
            ':special_requests' => $specialRequests !== '' ? $specialRequests : null,
            ':booking_status' => 'PENDING',
        ]);

        $bookingId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO booking_items (booking_id, item_id) VALUES (:booking_id, :item_id)'
        );
        foreach ($selectedItems as $itemId) {
            $itemStmt->execute([
                ':booking_id' => $bookingId,
                ':item_id' => $itemId,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['success' => true, 'errors' => [], 'booking_code' => $bookingCode];
}

/**
 * Fetch a booking and its selected dishes by booking_code.
 */
function get_booking_by_code(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare(
        'SELECT b.*, cp.name AS package_name, cp.price_per_head
         FROM bookings b
         LEFT JOIN catering_packages cp ON cp.package_id = b.package_id
         WHERE b.booking_code = :code
         LIMIT 1'
    );
    $stmt->execute([':code' => $code]);
    $booking = $stmt->fetch();

    if (!$booking) {
        return null;
    }

    $itemsStmt = $pdo->prepare(
        'SELECT fi.name, fc.name AS category_name
         FROM booking_items bi
         INNER JOIN food_items fi ON fi.item_id = bi.item_id
         INNER JOIN food_categories fc ON fc.category_id = fi.category_id
         WHERE bi.booking_id = :booking_id
         ORDER BY fc.display_order ASC, fi.name ASC'
    );
    $itemsStmt->execute([':booking_id' => $booking['booking_id']]);
    $booking['items'] = $itemsStmt->fetchAll();

    return $booking;
}

const BOOKING_STATUSES = ['PENDING', 'APPROVED', 'REJECTED', 'COMPLETED', 'CANCELLED'];
const PAYMENT_STATUSES = ['UNPAID', 'PARTIALLY_PAID', 'FULLY_PAID'];

/**
 * Fetch real-time dashboard statistics from database records.
 */
function get_dashboard_metrics(PDO $pdo): array
{
    $row = $pdo->query(
        "SELECT
            COUNT(*) AS total_bookings,
            SUM(CASE WHEN booking_status = 'PENDING' THEN 1 ELSE 0 END) AS pending_requests,
            SUM(CASE WHEN booking_status IN ('APPROVED', 'COMPLETED') THEN 1 ELSE 0 END) AS confirmed_events,
            COALESCE(SUM(amount_paid), 0) AS total_revenue
         FROM bookings"
    )->fetch();

    return [
        'total_bookings' => (int) ($row['total_bookings'] ?? 0),
        'pending_requests' => (int) ($row['pending_requests'] ?? 0),
        'confirmed_events' => (int) ($row['confirmed_events'] ?? 0),
        'total_revenue' => (float) ($row['total_revenue'] ?? 0.00),
    ];
}

/**
 * Fetch bookings filtered by classification ('GOVERNMENT' or 'NON_GOVERNMENT') and optional status.
 */
function get_bookings_by_classification(PDO $pdo, string $classification, ?string $statusFilter = null): array
{
    $sql = 'SELECT b.*, cp.name AS package_name, cp.price_per_head
            FROM bookings b
            LEFT JOIN catering_packages cp ON cp.package_id = b.package_id
            WHERE b.client_classification = :classification';
    $params = [':classification' => $classification];

    if ($statusFilter !== null && in_array($statusFilter, BOOKING_STATUSES, true)) {
        $sql .= ' AND b.booking_status = :status';
        $params[':status'] = $statusFilter;
    }

    $sql .= ' ORDER BY b.event_date ASC, b.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Fetch a single booking by ID with package and selected dishes.
 */
function get_booking_by_id(PDO $pdo, int $bookingId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT b.*, cp.name AS package_name, cp.price_per_head
         FROM bookings b
         LEFT JOIN catering_packages cp ON cp.package_id = b.package_id
         WHERE b.booking_id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        return null;
    }

    $itemsStmt = $pdo->prepare(
        'SELECT fi.item_id, fi.name, fc.name AS category_name
         FROM booking_items bi
         INNER JOIN food_items fi ON fi.item_id = bi.item_id
         INNER JOIN food_categories fc ON fc.category_id = fi.category_id
         WHERE bi.booking_id = :booking_id
         ORDER BY fc.display_order ASC, fi.name ASC'
    );
    $itemsStmt->execute([':booking_id' => $booking['booking_id']]);
    $booking['items'] = $itemsStmt->fetchAll();

    return $booking;
}

/**
 * Update a booking's status using an allowlist.
 */
function update_booking_status(PDO $pdo, int $bookingId, string $newStatus): array
{
    if ($bookingId <= 0 || !in_array($newStatus, BOOKING_STATUSES, true)) {
        return ['success' => false, 'error' => 'Invalid booking ID or status.'];
    }

    $stmt = $pdo->prepare('UPDATE bookings SET booking_status = :status WHERE booking_id = :id');
    $stmt->execute([
        ':status' => $newStatus,
        ':id' => $bookingId,
    ]);

    return ['success' => true, 'error' => null];
}

/**
 * Record a payment against a booking and recalculate amount_paid & payment_status.
 */
function record_booking_payment(
    PDO $pdo,
    int $bookingId,
    float $amount,
    string $method,
    string $referenceNo,
    string $notes,
    int $adminId
): array {
    if ($bookingId <= 0 || $amount <= 0) {
        return ['success' => false, 'error' => 'Payment amount must be greater than zero.'];
    }

    $method = trim($method) !== '' ? trim($method) : 'Cash';
    $referenceNo = trim($referenceNo);
    $notes = trim($notes);

    $stmt = $pdo->prepare('SELECT booking_id, total_amount, amount_paid FROM bookings WHERE booking_id = :id LIMIT 1');
    $stmt->execute([':id' => $bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        return ['success' => false, 'error' => 'Booking not found.'];
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO payments (booking_id, amount, payment_method, reference_no, notes, recorded_by)
             VALUES (:booking_id, :amount, :method, :ref, :notes, :admin_id)'
        );
        $ins->execute([
            ':booking_id' => $bookingId,
            ':amount' => $amount,
            ':method' => $method,
            ':ref' => $referenceNo !== '' ? $referenceNo : null,
            ':notes' => $notes !== '' ? $notes : null,
            ':admin_id' => $adminId,
        ]);

        $newPaid = round((float) $booking['amount_paid'] + $amount, 2);
        $totalAmount = (float) $booking['total_amount'];

        if ($newPaid <= 0) {
            $newPaymentStatus = 'UNPAID';
        } elseif ($totalAmount > 0 && $newPaid >= $totalAmount) {
            $newPaymentStatus = 'FULLY_PAID';
        } else {
            $newPaymentStatus = 'PARTIALLY_PAID';
        }

        $upd = $pdo->prepare(
            'UPDATE bookings SET amount_paid = :paid, payment_status = :pstatus WHERE booking_id = :id'
        );
        $upd->execute([
            ':paid' => $newPaid,
            ':pstatus' => $newPaymentStatus,
            ':id' => $bookingId,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['success' => true, 'error' => null];
}

/**
 * Format booking status / payment status labels cleanly.
 */
function format_status_label(string $status): string
{
    return ucwords(strtolower(str_replace('_', ' ', $status)));
}
