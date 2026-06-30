<?php

declare(strict_types=1);

/**
 * Application bootstrap & configuration.
 *
 * Loads environment variables from the project ".env" file, configures
 * secure session handling, sends hardened HTTP response headers and exposes
 * a small set of global constants used across the app.
 */

// ---------------------------------------------------------------------------
//  Paths
// ---------------------------------------------------------------------------
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');

// ---------------------------------------------------------------------------
//  Minimal .env loader (no external dependency)
// ---------------------------------------------------------------------------
function load_env(string $file): void
{
    if (!is_readable($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Strip an inline comment that is not inside quotes.
        if (!preg_match('/^["\'].*["\']$/', $value) && str_contains($value, ' #')) {
            $value = trim(substr($value, 0, strpos($value, ' #')));
        }
        // Strip surrounding quotes.
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'")) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    return match (strtolower((string) $value)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $value,
    };
}

load_env(BASE_PATH . '/.env');

// ---------------------------------------------------------------------------
//  App constants
// ---------------------------------------------------------------------------
define('APP_NAME', (string) env('APP_NAME', 'MediCare HMS'));
define('APP_ENV', (string) env('APP_ENV', 'production'));
define('APP_DEBUG', (bool) env('APP_DEBUG', false));
define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));
define('APP_CURRENCY', (string) env('APP_CURRENCY', '$'));

date_default_timezone_set((string) env('APP_TIMEZONE', 'UTC'));

// ---------------------------------------------------------------------------
//  Error reporting (verbose locally, silent in production)
// ---------------------------------------------------------------------------
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ---------------------------------------------------------------------------
//  Security headers (defense in depth)
// ---------------------------------------------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "img-src 'self' data: https:; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://unpkg.com; "
        . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net data:; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com; "
        . "connect-src 'self'"
    );
}

// ---------------------------------------------------------------------------
//  Secure session
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (($_SERVER['HTTPS'] ?? '') === 'on'),
    ]);
    session_name('HMSSESSID');
    session_start();
}

// ---------------------------------------------------------------------------
//  Core includes
// ---------------------------------------------------------------------------
require_once APP_PATH . '/Database.php';
require_once APP_PATH . '/helpers.php';
require_once APP_PATH . '/auth.php';
