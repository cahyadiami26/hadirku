<?php
/**
 * HadirQu — API: Kehadiran
 * GET  /api/attendance.php?from=YYYY-MM-DD&to=YYYY-MM-DD  → riwayat saya
 * POST /api/attendance.php  { latitude, longitude, selfie(dataURL) } → catat presensi ponsel
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/presence.php';
$auth = api_require_auth();

if ($auth['type'] !== 'member') {
    json_out(['ok' => false, 'error' => 'forbidden', 'message' => 'Endpoint khusus anggota.'], 403);
}
$mid = $auth['id'];
$mem = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);
if (!$mem) json_out(['ok' => false, 'error' => 'not_found'], 404);
$gid = (int) $mem['group_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
    $to   = $_GET['to'] ?? today();
    $rows = db_all("SELECT id, type, direction, latitude, longitude, photo, server_time, status, note
                    FROM attendance WHERE member_id = ? AND DATE(server_time) BETWEEN ? AND ?
                    ORDER BY server_time DESC LIMIT 500", 'iss', [$mid, $from, $to]);
    foreach ($rows as &$r) {
        if (!empty($r['photo'])) $r['photo_url'] = UPLOADS_URL . '/selfies/' . $r['photo'];
    }
    unset($r);
    json_out(['ok' => true, 'from' => $from, 'to' => $to, 'data' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in  = api_input();
    $res = record_phone_presence(
        $gid,
        $mid,
        (isset($in['latitude']) && $in['latitude'] !== '') ? (float) $in['latitude'] : null,
        (isset($in['longitude']) && $in['longitude'] !== '') ? (float) $in['longitude'] : null,
        $in['selfie'] ?? null
    );
    json_out($res, $res['ok'] ? 200 : 422);
}

json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
