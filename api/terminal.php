<?php
/**
 * HadirQu — API: Endpoint Terminal ESP32 (tap RFID)
 * POST /api/terminal.php   { hwid: "A1B2", rfid: "04A1B2C3D5" }
 *   (menerima JSON atau form-urlencoded; GET ?hwid=&rfid= untuk tes manual)
 *
 * Response JSON:
 *   { ok:true,  result:"ok",            member:"Budi", direction:"in", status:"hadir", time:"07:01:22" }
 *   { ok:true,  result:"ok",            ..., status:"terlambat" }
 *   { ok:false, result:"complete",       member:"Budi" }        (sudah masuk+pulang)
 *   { ok:false, result:"unknown_card" }
 *   { ok:false, result:"terminal_not_found" | "terminal_inactive" }
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/presence.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['ok' => false, 'result' => 'method_not_allowed'], 405);
}

$in   = api_input();
$hwid = strtoupper(trim($in['hwid'] ?? $_GET['hwid'] ?? ''));
$rfid = strtoupper(trim($in['rfid'] ?? $_GET['rfid'] ?? ''));

if (!valid_hwid($hwid) || $rfid === '') {
    json_out(['ok' => false, 'result' => 'invalid_input', 'message' => 'hwid (4 hex) dan rfid wajib.'], 422);
}

$terminal = db_row("SELECT * FROM terminals WHERE hwid = ?", 's', [$hwid]);
if (!$terminal)            json_out(['ok' => false, 'result' => 'terminal_not_found', 'message' => 'HWID belum didaftarkan admin.']);
if ($terminal['status'] !== 'active') json_out(['ok' => false, 'result' => 'terminal_inactive', 'message' => 'Terminal dinonaktifkan admin.']);

// update last_seen terminal (heartbeat)
db_query("UPDATE terminals SET last_seen = NOW() WHERE id = ?", 'i', [(int) $terminal['id']]);

$res = record_terminal_presence((int) $terminal['id'], $rfid);

if ($res['ok']) {
    json_out([
        'ok'       => true,
        'result'   => 'ok',
        'member'   => $res['member'],
        'direction' => $res['direction'] === 'in' ? 'in' : 'out',
        'status'   => $res['status'],        // hadir | terlambat
        'time'     => date('H:i:s'),
    ]);
}

json_out([
    'ok'     => false,
    'result' => $res['code'],                 // unknown_card | complete
    'member' => $res['member'] ?? null,
    'message' => $res['message'] ?? null,
    'time'   => date('H:i:s'),
]);
