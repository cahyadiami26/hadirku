<?php
/**
 * HadirQu — API: Login (semua peran)
 * POST { login: "superadmin|admin" → username, member → nomor telepon,
 *        password, role: "superadmin"|"admin"|"member" (opsional; auto-deteksi bila kosong) }
 * Response 200 { ok, token, expires_in, profile }
 */
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

$in       = api_input();
$login    = trim($in['login'] ?? $in['username'] ?? $in['phone'] ?? '');
$password = $in['password'] ?? '';
$role     = $in['role'] ?? '';

if ($login === '' || $password === '') {
    json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'login dan password wajib diisi.'], 422);
}

// ---------- Member: login dengan nomor telepon ----------
if ($role === 'member' || ($role === '' && preg_match('/^[0-9+\-\s]{8,}$/', $login))) {
    $m = db_row("SELECT * FROM members WHERE phone = ?", 's', [$login]);
    if ($m && verify_pass($password, $m['password'])) {
        $token = api_issue_token('member', (int) $m['id']);
        log_activity('member', (int) $m['id'], 'login', 'api', null, null, ['via' => 'api'], (int) $m['group_id']);
        json_out([
            'ok' => true,
            'token' => $token,
            'expires_in' => 30 * 86400,
            'profile' => api_profile(['type' => 'member', 'id' => (int) $m['id']]),
        ]);
    }
    json_out(['ok' => false, 'error' => 'invalid_credentials', 'message' => 'Nomor telepon atau password salah.'], 401);
}

// ---------- Superadmin ----------
if ($role === 'superadmin' || $role === '') {
    $s = db_row("SELECT * FROM superadmin WHERE username = ?", 's', [$login]);
    if ($s && verify_pass($password, $s['password'])) {
        $token = api_issue_token('superadmin', (int) $s['id']);
        log_activity('superadmin', (int) $s['id'], 'login', 'api', null, null, ['via' => 'api']);
        json_out([
            'ok' => true,
            'token' => $token,
            'expires_in' => 30 * 86400,
            'profile' => api_profile(['type' => 'superadmin', 'id' => (int) $s['id']]),
        ]);
    }
    if ($role === 'superadmin') {
        json_out(['ok' => false, 'error' => 'invalid_credentials', 'message' => 'Username atau password salah.'], 401);
    }
}

// ---------- Admin group ----------
if ($role === 'admin' || $role === '') {
    $a = db_row("SELECT * FROM admins WHERE username = ?", 's', [$login]);
    if ($a && verify_pass($password, $a['password'])) {
        $token = api_issue_token('admin', (int) $a['id']);
        log_activity('admin', (int) $a['id'], 'login', 'api', null, null, ['via' => 'api'], (int) $a['group_id']);
        json_out([
            'ok' => true,
            'token' => $token,
            'expires_in' => 30 * 86400,
            'profile' => api_profile(['type' => 'admin', 'id' => (int) $a['id']]),
        ]);
    }
}

json_out(['ok' => false, 'error' => 'invalid_credentials', 'message' => 'Username atau password salah.'], 401);
