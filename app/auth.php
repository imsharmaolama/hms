<?php

declare(strict_types=1);

/**
 * Authentication & role-based access control (RBAC).
 *
 * Roles: admin | doctor | receptionist | patient
 */

/** Attempt to authenticate a user; returns the user row or null. */
function attempt_login(string $email, string $password): ?array
{
    $user = Database::first(
        'SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1',
        [$email]
    );

    if ($user === null || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    // Transparently upgrade legacy hashes.
    if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT)) {
        Database::run(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($password, PASSWORD_BCRYPT), $user['id']]
        );
    }

    return $user;
}

/** Establish the authenticated session (with id regeneration). */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'avatar'    => $user['avatar'] ?? null,
    ];
    Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function user_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function has_role(string ...$roles): bool
{
    return in_array(user_role(), $roles, true);
}

/** Guard: require an authenticated user. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
}

/** Guard: require one of the given roles. */
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        flash('danger', 'You do not have permission to access that page.');
        redirect('dashboard.php');
    }
}

/** The dashboard landing path is shared; modules self-guard by role. */
function home_for_role(?string $role): string
{
    return 'dashboard.php';
}

/**
 * Resolve the patient/doctor record id linked to the current user, if any.
 * Useful so patients only see their own data.
 */
function current_patient_id(): ?int
{
    $u = current_user();
    if ($u === null) {
        return null;
    }
    $id = Database::scalar('SELECT id FROM patients WHERE user_id = ? LIMIT 1', [$u['id']]);
    return $id ? (int) $id : null;
}

function current_doctor_id(): ?int
{
    $u = current_user();
    if ($u === null) {
        return null;
    }
    $id = Database::scalar('SELECT id FROM doctors WHERE user_id = ? LIMIT 1', [$u['id']]);
    return $id ? (int) $id : null;
}
