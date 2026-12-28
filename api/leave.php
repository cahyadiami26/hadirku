<?php
/**
 * HadirQu — API: Pengajuan ijin/sakit/cuti/perubahan jadwal
 * GET  /api/leave.php   → daftar pengajuan saya
 * POST /api/leave.php   { type, start_date, end_date?, reason }
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/notif.php';
$auth = api_require_auth();

if ($auth['type'] !== 'member') {
    json_out(['ok' => false, 'error' => 'forbidden', 'message' => 'Endpoint khusus anggota.'], 403);
}
$mid = $auth['id'];
$mem = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);
if (!$mem) json_out(['ok' => false, 'error' => 'not_found'], 404);
$gid = (int) $mem['group_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = db_all("SELECT lr.*, a.name AS approver_name FROM leave_requests lr
                    LEFT JOIN members a ON a.id = lr.approved_by
                    WHERE lr.member_id = ? ORDER BY lr.created_at DESC LIMIT 100", 'i', [$mid]);
    json_out(['ok' => true, 'data' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in   = api_input();
    $type = in_array($in['type'] ?? '', ['ijin','sakit','cuti','perubahan_jadwal']) ? $in['type'] : '';
    $from = $in['start_date'] ?? '';
    $to   = $in['end_date'] ?? $in['start_date'] ?? '';
    $reason = trim($in['reason'] ?? '');

    if ($type === '') json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'Jenis pengajuan tidak valid.'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'Format tanggal harus YYYY-MM-DD.'], 422);
    }
    if (strtotime($to) < strtotime($from)) json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'Tanggal selesai < tanggal mulai.'], 422);
    if ($reason === '') json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'Alasan wajib diisi.'], 422);

    $id = db_insert("INSERT INTO leave_requests (group_id, member_id, type, start_date, end_date, reason, status)
                     VALUES (?,?,?,?,?,?, 'pending')", 'iissss', [$gid, $mid, $type, $from, $to, $reason]);
    log_activity('member', $mid, 'create', 'leave_requests', $id, null, ['type' => $type], $gid);
    notify_leave_request(['group_id' => $gid, 'member_id' => $mid, 'type' => $type, 'start_date' => $from, 'end_date' => $to, 'reason' => $reason]);
    json_out(['ok' => true, 'id' => $id, 'status' => 'pending'], 201);
}

json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
