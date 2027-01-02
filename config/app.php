<?php
/**
 * Application Configuration
 * CLIVES Catering – Authentication System
 */

declare(strict_types=1);

define('APP_NAME', 'CLIVES Catering');
define('APP_TAGLINE', 'A Creative Catering');
define('APP_FOUNDED_YEAR', '2002');

// Set to 'production' when deployed to a live server.
// In 'local' mode, password reset links are also shown in a dev notice
// so recovery can be tested without an SMTP mail server.
define('APP_ENV', getenv('CLIVES_APP_ENV') ?: 'local');

// Security & Token Settings
define('PASSWORD_MIN_LENGTH', 8);
define('RESET_TOKEN_TTL_MINUTES', 30);
define('REMEMBER_ME_TTL_DAYS', 30);
define('REMEMBER_COOKIE_NAME', 'clives_remember');

// Database Configuration (override via environment variables in production)
define('DB_HOST', getenv('CLIVES_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('CLIVES_DB_PORT') ?: '3306');
define('DB_NAME', getenv('CLIVES_DB_NAME') ?: 'clives_catering');
define('DB_USER', getenv('CLIVES_DB_USER') ?: 'root');
define('DB_PASS', getenv('CLIVES_DB_PASS') !== false ? getenv('CLIVES_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');
define('DB_SSL', filter_var(getenv('CLIVES_DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('DB_SSL_CA', getenv('CLIVES_DB_SSL_CA') ?: '');
define('USE_DB_SESSIONS', filter_var(getenv('CLIVES_DB_SESSIONS') ?: (getenv('VERCEL') ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN));
