<?php
/**
 * HadirQu — API: Rekap kehadiran (admin/superadmin)
 * GET /api/rekap.php?period=harian|mingguan|bulanan|custom&start=&end=&member_id=&group_id=
 * - admin  → selalu group miliknya
 * - superadmin → wajib kirim group_id
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/rekap.php';
$auth = api_require_auth();

if ($auth['type'] === 'admin') {
    $gid = (int) db_row("SELECT group_id FROM admins WHERE id = ?", 'i', [$auth['id']])['group_id'];
} elseif ($auth['type'] === 'superadmin') {
    $gid = (int) ($_GET['group_id'] ?? 0);
    if (!$gid) json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'group_id wajib untuk superadmin.'], 422);
} else {
    json_out(['ok' => false, 'error' => 'forbidden'], 403);
}

$period = $_GET['period'] ?? 'bulanan';
$today = today();
if ($period === 'harian')        { $start = $end = $today; }
elseif ($period === 'mingguan')  { $start = date('Y-m-d', strtotime('monday this week')); $end = date('Y-m-d', strtotime('sunday this week')); }
elseif ($period === 'bulanan')   { $start = date('Y-m-01'); $end = date('Y-m-t'); }
else                             { $start = $_GET['start'] ?? $today; $end = $_GET['end'] ?? $today; }

$data = get_rekap_data($gid, $start, $end, isset($_GET['member_id']) ? (int) $_GET['member_id'] : null);
json_out(['ok' => true] + $data);
