<?php

declare(strict_types=1);

/**
 * Global helper functions: output escaping, CSRF, flash messages,
 * redirects, validation and formatting.
 */

/** HTML-escape a value for safe output (XSS protection). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute URL within the app. */
function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

/** Redirect helper that always terminates the request. */
function redirect(string $path): never
{
    $location = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $location);
    exit;
}

/** Read POST value as a trimmed string. */
function input(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Read GET value as a trimmed string. */
function query(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

// ---------------------------------------------------------------------------
//  CSRF protection
// ---------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Hidden input markup containing the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Validate the CSRF token on state-changing requests; abort on mismatch. */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid or expired security token. Please go back and try again.');
    }
}

// ---------------------------------------------------------------------------
//  Flash messages
// ---------------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Return and clear queued flash messages. */
function take_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

// ---------------------------------------------------------------------------
//  Formatting
// ---------------------------------------------------------------------------
function money(float|int|string $amount): string
{
    return APP_CURRENCY . number_format((float) $amount, 2);
}

function format_date(?string $date, string $fmt = 'M j, Y'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($fmt, $ts) : '—';
}

function format_time(?string $time): string
{
    if (empty($time)) {
        return '—';
    }
    $ts = strtotime($time);
    return $ts ? date('g:i A', $ts) : '—';
}

/** Compute age in years from a date of birth. */
function age_from(?string $dob): string
{
    if (empty($dob) || $dob === '0000-00-00') {
        return '—';
    }
    try {
        $diff = (new DateTime($dob))->diff(new DateTime('now'));
        return $diff->y . ' yrs';
    } catch (Exception) {
        return '—';
    }
}

/** Map a domain status to a Bootstrap badge colour. */
function status_badge(string $status): string
{
    return match (strtolower($status)) {
        'confirmed', 'paid', 'completed', 'active' => 'success',
        'scheduled', 'partial', 'pending'          => 'info',
        'unpaid', 'no_show'                         => 'warning',
        'cancelled', 'inactive'                     => 'danger',
        default                                     => 'secondary',
    };
}

/** Pretty label for enum-ish values. */
function label(string $value): string
{
    return ucwords(str_replace('_', ' ', $value));
}

// ---------------------------------------------------------------------------
//  Validation helpers
// ---------------------------------------------------------------------------
function is_email(string $value): bool
{
    return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
}

/** Generate a sequential-ish unique reference, e.g. INV-2026-0007. */
function next_reference(string $prefix, string $table, string $column): string
{
    $year = date('Y');
    $count = (int) Database::scalar("SELECT COUNT(*) FROM {$table}") + 1;
    return sprintf('%s-%s-%04d', $prefix, $year, $count);
}

// ---------------------------------------------------------------------------
//  Audit log
// ---------------------------------------------------------------------------
function log_activity(string $action, ?string $meta = null): void
{
    try {
        Database::run(
            'INSERT INTO activity_log (user_id, action, meta, ip_address) VALUES (?, ?, ?, ?)',
            [current_user()['id'] ?? null, $action, $meta, $_SERVER['REMOTE_ADDR'] ?? null]
        );
    } catch (Throwable) {
        // Logging must never break the request.
    }
}
