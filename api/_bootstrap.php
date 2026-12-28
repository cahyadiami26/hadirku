<?php
/**
 * HadirQu — Bootstrap khusus API (JSON + token auth)
 * Semua endpoint API melewati file ini (bukan bootstrap web UI).
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/activity_log.php'; // log_activity()
require_once __DIR__ . '/../includes/notif.php';        // notify_* (Fonnte)
require_once __DIR__ . '/../includes/presence.php';     // record_*_presence()

// JSON + CORS (untuk aplikasi Android / PWA).
// Produksi: https://hardirqu.paduapps.web.id — API berbasis token (header Authorization),
// bukan cookie, sehingga origin bebas '*' aman dan mendukung domain mana pun.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// Paksa JSON & tanpa cache
header('Cache-Control: no-store');

/**
 * Baca body JSON bila ada.
 */
function api_input(): array
{
    static $in = null;
    if ($in === null) {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        $in = is_array($json) ? $json : $_POST;
    }
    return $in;
}

/**
 * Ambil user dari token Bearer (header Authorization atau query ?token=).
 * Mengembalikan ['type'=>'member|admin|superadmin', 'id'=>int] atau null.
 */
function api_auth(): ?array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $token = '';
    if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) $token = $m[1];
    if ($token === '' && isset($_GET['token'])) $token = $_GET['token'];
    if ($token === '') return null;

    $row = db_row("SELECT * FROM api_tokens WHERE token = ?", 's', [$token]);
    if (!$row || strtotime($row['expires_at']) < time()) return null;

    db_query("UPDATE api_tokens SET last_used = NOW(), ip_address = ? WHERE id = ?", 'si', [$_SERVER['REMOTE_ADDR'] ?? null, $row['id']]);
    return ['type' => $row['user_type'], 'id' => (int) $row['user_id']];
}

/**
 * Wajib token valid; selain itu 401.
 */
function api_require_auth(): array
{
    $u = api_auth();
    if (!$u) json_out(['ok' => false, 'error' => 'unauthorized', 'message' => 'Token tidak valid atau kedaluwarsa.'], 401);
    return $u;
}

/**
 * Buat token baru untuk user (expire 30 hari).
 */
function api_issue_token(string $type, int $id): string
{
    $token = random_token(32); // 64 hex
    db_query("INSERT INTO api_tokens (user_type, user_id, token, expires_at, ip_address) VALUES (?,?,?,?,?)",
        'sisss', [$type, $id, $token, date('Y-m-d H:i:s', time() + 30 * 86400), $_SERVER['REMOTE_ADDR'] ?? null]);
    return $token;
}

/**
 * Data profil user API.
 */
function api_profile(array $auth): array
{
    if ($auth['type'] === 'superadmin') {
        $s = db_row("SELECT id, username, name, email FROM superadmin WHERE id = ?", 'i', [$auth['id']]);
        return $s ? ['role' => 'superadmin'] + $s : [];
    }
    if ($auth['type'] === 'admin') {
        $a = db_row("SELECT a.id, a.username, a.name, a.email, a.phone, a.group_id, g.name AS group_name
                     FROM admins a JOIN groups g ON g.id = a.group_id WHERE a.id = ?", 'i', [$auth['id']]);
        return $a ? ['role' => 'admin'] + $a : [];
    }
    $m = db_row("SELECT m.id, m.name, m.phone, m.email, m.jabatan, m.divisi, m.atasan_id, m.group_id, g.name AS group_name
                 FROM members m JOIN groups g ON g.id = m.group_id WHERE m.id = ?", 'i', [$auth['id']]);
    return $m ? ['role' => 'member'] + $m : [];
}
