<?php
/**
 * Single Front-Controller for Vercel Serverless PHP (1 Function Total)
 * Routes all public and admin PHP requests to the corresponding file in /public.
 */

declare(strict_types=1);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($uriPath === '/' || $uriPath === '') {
    $uriPath = '/index.php';
} elseif ($uriPath === '/admin' || $uriPath === '/admin/') {
    $uriPath = '/admin/login.php';
}

$publicRoot = realpath(__DIR__ . '/../public');
$requested = $publicRoot !== false
    ? realpath($publicRoot . '/' . ltrim($uriPath, '/'))
    : false;

if (
    $publicRoot === false ||
    $requested === false ||
    !str_starts_with($requested, $publicRoot . DIRECTORY_SEPARATOR) ||
    !is_file($requested) ||
    strtolower(pathinfo($requested, PATHINFO_EXTENSION)) !== 'php'
) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = $requested;
$_SERVER['SCRIPT_NAME'] = $uriPath;
$_SERVER['PHP_SELF'] = $uriPath;

chdir(dirname($requested));
require $requested;
