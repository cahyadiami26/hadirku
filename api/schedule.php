<?php
/**
 * HadirQu — API: Jadwal saya
 * GET /api/schedule.php?from=YYYY-MM-DD&to=YYYY-MM-DD (default bulan ini)
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/presence.php';
$auth = api_require_auth();

if ($auth['type'] !== 'member') {
    json_out(['ok' => false, 'error' => 'forbidden', 'message' => 'Endpoint khusus anggota.'], 403);
}
$mem = db_row("SELECT * FROM members WHERE id = ?", 'i', [$auth['id']]);
if (!$mem) json_out(['ok' => false, 'error' => 'not_found'], 404);

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');

$assignments = db_all("SELECT sa.*, s.name, s.color, s.start_time, s.end_time, s.break_start, s.break_end
                       FROM schedule_assignments sa JOIN schedules s ON s.id = sa.schedule_id
                       WHERE sa.group_id = ? AND (sa.member_id = ? OR sa.divisi = ?)
                         AND sa.valid_from <= ? AND (sa.valid_to IS NULL OR sa.valid_to >= ?)",
    'iisss', [(int) $mem['group_id'], (int) $mem['id'], $mem['divisi'] ?? '', $to, $from]);

// ekspansi jadi daftar tanggal
$days = [];
foreach ($assignments as $a) {
    $startTs = max(strtotime($a['valid_from']), strtotime($from));
    $endTs   = min(strtotime($a['valid_to'] ?: $to), strtotime($to));
    for ($t = $startTs; $t <= $endTs; $t = strtotime('+1 day', $t)) {
        $d = date('Y-m-d', $t);
        if (!isset($days[$d])) $days[$d] = [];
        $days[$d][] = [
            'schedule_id' => (int) $a['schedule_id'],
            'name'        => $a['name'],
            'color'       => $a['color'],
            'start_time'  => $a['start_time'],
            'end_time'    => $a['end_time'],
            'break_start' => $a['break_start'],
            'break_end'   => $a['break_end'],
            'scope'       => $a['member_id'] ? 'individu' : 'divisi',
        ];
    }
}
ksort($days);

json_out([
    'ok' => true,
    'from' => $from,
    'to' => $to,
    'today' => $days[today()] ?? [],
    'data' => $days,
]);
