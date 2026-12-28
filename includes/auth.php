<?php
/**
 * HadirQu — Authentication & Session (Web UI)
 * ------------------------------------------------------------
 * Tiga peran: superadmin, admin, member.
 * Session menyimpan: type, id, name, group_id.
 */
require_once __DIR__ . '/functions.php';

session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    // Cookie aman di HTTPS (produksi: hardirqu.paduapps.web.id)
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => defined('IS_HTTPS') ? IS_HTTPS : false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Data user saat ini dari session, atau null.
 */
function current_user(): ?array
{
    if (empty($_SESSION['hq_user'])) return null;
    return $_SESSION['hq_user'];
}

/**
 * Apakah sudah login.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Login user (set session). $type: superadmin|admin|member
 */
function do_login(string $type, array $userRow, ?int $groupId = null): void
{
    $_SESSION['hq_user'] = [
        'type'     => $type,
        'id'       => (int) $userRow['id'],
        'name'     => $userRow['name'] ?? ($userRow['username'] ?? 'User'),
        'username' => $userRow['username'] ?? null,
        'group_id' => $groupId,
    ];
    $_SESSION['hq_login_at'] = time();
}

/**
 * Logout.
 */
function do_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Wajib login (role apa pun). Redirect ke portal login jika belum.
 */
function require_auth(): array
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/index.php');
    }
    return current_user();
}

/**
 * Wajib login dengan role tertentu. $role: superadmin|admin|member
 */
function require_role(string $role): array
{
    $u = require_auth();
    if ($u['type'] !== $role) {
        // Arahkan ke dashboard masing-masing
        $map = [
            'superadmin' => BASE_URL . '/superadmin/index.php',
            'admin'      => BASE_URL . '/admin/index.php',
            'member'     => BASE_URL . '/karyawan/index.php',
        ];
        redirect($map[$u['type']] ?? BASE_URL . '/index.php');
    }
    return $u;
}

/**
 * Verifikasi password (bcrypt).
 */
function verify_pass(string $input, string $hash): bool
{
    return password_verify($input, $hash);
}

/**
 * Hash password.
 */
function hash_pass(string $plain): string
{
    return password_hash($plain, PASSWORD_BCRYPT);
}
