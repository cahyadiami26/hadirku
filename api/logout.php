<?php
/**
 * HadirQu — API: Logout (cabut token aktif)
 * POST /api/logout.php  (Authorization: Bearer <token>)
 */
require_once __DIR__ . '/_bootstrap.php';
$auth = api_require_auth();

$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
    db_query("DELETE FROM api_tokens WHERE token = ?", 's', [$m[1]]);
}
json_out(['ok' => true, 'message' => 'Token dicabut.']);
