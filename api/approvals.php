<?php
/**
 * HadirQu — API: Approval pengajuan bawahan (atasan = member yang login)
 * GET  /api/approvals.php              → pending + riwayat
 * POST /api/approvals.php { id, action: approve|reject, response_note? }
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
    $pending = db_all("SELECT lr.*, m.name FROM leave_requests lr JOIN members m ON m.id = lr.member_id
                       WHERE lr.group_id = ? AND m.atasan_id = ? AND lr.status = 'pending'
                       ORDER BY lr.created_at ASC", 'ii', [$gid, $mid]);
    $history = db_all("SELECT lr.*, m.name FROM leave_requests lr JOIN members m ON m.id = lr.member_id
                       WHERE lr.group_id = ? AND m.atasan_id = ? AND lr.status <> 'pending'
                       ORDER BY lr.responded_at DESC LIMIT 100", 'ii', [$gid, $mid]);
    json_out(['ok' => true, 'pending' => $pending, 'history' => $history]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in   = api_input();
    $id   = (int) ($in['id'] ?? 0);
    $act  = ($in['action'] ?? '') === 'approve' ? 'approved' : (($in['action'] ?? '') === 'reject' ? 'rejected' : '');
    $note = trim($in['response_note'] ?? '');

    if (!$id || !$act) json_out(['ok' => false, 'error' => 'invalid_input', 'message' => 'id dan action (approve/reject) wajib.'], 422);

    $lr = db_row("SELECT lr.* FROM leave_requests lr
                  JOIN members m ON m.id = lr.member_id
                  WHERE lr.id = ? AND lr.group_id = ? AND m.atasan_id = ? AND lr.status = 'pending'",
        'iii', [$id, $gid, $mid]);
    if (!$lr) json_out(['ok' => false, 'error' => 'not_found', 'message' => 'Pengajuan tidak ditemukan / bukan bawahan Anda.'], 404);

    db_query("UPDATE leave_requests SET status=?, approved_by=?, response_note=?, responded_at=NOW() WHERE id=?",
        'sisi', [$act, $mid, $note, $id]);
    log_activity('member', $mid, 'update', 'leave_requests', $id, ['status' => 'pending'], ['status' => $act], $gid);
    notify_leave_result(array_merge($lr, ['status' => $act]));
    json_out(['ok' => true, 'id' => $id, 'status' => $act]);
}

json_out(['ok' => false, 'error' => 'method_not_allowed'], 405);
