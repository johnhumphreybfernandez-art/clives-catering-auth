<?php
/**
 * Automatic Government Booking Document Generator (PDF Download)
 * CLIVES Catering Management System
 *
 * Streams a printable PDF matching the official Clives Foods and Catering Services
 * layout, populated directly from the selected Government booking in MySQL.
 * Downloading never alters booking_status or payment_status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/catering.php';
require_once __DIR__ . '/../../includes/pdf_generator.php';

$pdo = get_pdo();
$adminUser = require_admin($pdo, 'login.php');

$bookingId = (int) ($_GET['id'] ?? 0);
$booking = $bookingId > 0 ? get_booking_by_id($pdo, $bookingId) : null;

if ($booking === null || $booking['client_classification'] !== 'GOVERNMENT') {
    set_flash('error', 'Government booking record not found.');
    redirect('bookings-government.php');
}

$logoPath = __DIR__ . '/../assets/img/clives-logo.jpg';
$pdfBytes = generate_government_booking_pdf($booking, $logoPath);

$safeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $booking['booking_code']) ?: 'DOCUMENT';
$filename = 'CLIVES-Gov-Booking-' . $safeCode . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, max-age=0, must-revalidate');

echo $pdfBytes;
exit;
