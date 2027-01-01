<?php
/**
 * CLI-Only Admin Account Provisioning Script
 *
 * Usage:
 *   php database/create_admin.php "Admin Name" "admin@clivescatering.com" "+63 912 345 6789" "StrongPass!123"
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: This script may only be run from the command line.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';

if ($argc < 5) {
    fwrite(STDERR, "Usage: php database/create_admin.php \"Full Name\" \"email@example.com\" \"Contact Number\" \"Password\"\n");
    exit(1);
}

$fullName = trim($argv[1]);
$email = strtolower(trim($argv[2]));
$contactNumber = trim($argv[3]);
$password = $argv[4];

if ($fullName === '' || !is_valid_email($email) || $contactNumber === '') {
    fwrite(STDERR, "Error: Invalid name, email, or contact number.\n");
    exit(1);
}

$passwordError = validate_password_strength($password);
if ($passwordError !== null) {
    fwrite(STDERR, "Error: {$passwordError}\n");
    exit(1);
}

try {
    $pdo = get_pdo();

    $checkStmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        fwrite(STDERR, "Error: An account with that email already exists.\n");
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insertStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, contact_number, password, role, account_status)
         VALUES (:full_name, :email, :contact_number, :password, :role, :status)'
    );
    $insertStmt->execute([
        ':full_name' => $fullName,
        ':email' => $email,
        ':contact_number' => $contactNumber,
        ':password' => $hash,
        ':role' => 'ADMIN',
        ':status' => 'ACTIVE',
    ]);

    fwrite(STDOUT, "Admin account created successfully for {$email} (ID: {$pdo->lastInsertId()}).\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Database error: " . $e->getMessage() . "\n");
    exit(1);
}
