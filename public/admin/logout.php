<?php
/**
 * Admin Logout Endpoint (CSRF-Protected POST)
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    redirect('login.php');
}

$pdo = get_pdo();
logout_user($pdo);

set_flash('success', 'You have been signed out securely.');
redirect('login.php');
