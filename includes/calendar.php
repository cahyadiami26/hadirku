<?php
/**
 * HadirQu — Helper Kalender Jadwal (dipakai dashboard admin, dashboard karyawan,
 * dan halaman jadwal). Satu sumber logika ekspansi penugasan → tanggal.
 */

/**
 * Kumpulkan event jadwal untuk satu bulan.
 *
 * Opsi:
 *   'member' => array row anggota (id, name, divisi) → event individu + divisi pengikat anggota
 *   'divisi' => string nama divisi (filter admin, hanya penugasan divisi tsb)
 *   'year' / 'month' => bulan target (default: bulan berjalan)
 *
 * @return array{events:array, monthStart:int, year:int, month:int}
 */
function hq_calendar_events(int $gid, array $opts = []): array
{
    $year  = isset($opts['year'])  ? (int) $opts['year']  : (int) date('Y');
    $month = isset($opts['month']) ? (int) $opts['month'] : (int) date('n');
    if ($month < 1) { $month = 12; $year--; }
    if ($month > 12) { $month = 1; $year++; }

    $member = $opts['member'] ?? null;
    $divisi = $opts['divisi'] ?? null;

    $monthStart = mktime(0, 0, 0, $month, 1, $year);
    $monthEnd   = mktime(0, 0, 0, $month + 1, 0, $year);

    if ($member) {
        // per-orang: penugasan individu + penugasan divisi yang mengikat dia
        $rows = db_all("SELECT sa.*, s.name sname, s.color, s.start_time, s.end_time
                        FROM schedule_assignments sa JOIN schedules s ON s.id = sa.schedule_id
                        WHERE sa.group_id = ? AND (sa.member_id = ? OR sa.divisi = ?)",
            'iis', [$gid, (int) $member['id'], $member['divisi'] ?? '']);
        foreach ($rows as &$r) {
            $r['isSelf'] = (bool) $r['member_id'];
            $r['target'] = $r['member_id'] ? $member['name'] : ($r['divisi'] ?? '');
        }
        unset($r);
    } else {
        // semua penugasan group (semua bagian & per-orang)
        $rows = db_all("SELECT sa.*, s.name sname, s.color, s.start_time, s.end_time, m.name mname
                        FROM schedule_assignments sa
                        JOIN schedules s ON s.id = sa.schedule_id
                        LEFT JOIN members m ON m.id = sa.member_id
                        WHERE sa.group_id = ?", 'i', [$gid]);
        foreach ($rows as &$r) {
            $r['isSelf'] = (bool) $r['member_id'];
            $r['target'] = $r['member_id'] ? $r['mname'] : $r['divisi'];
        }
        unset($r);
        if ($divisi !== null && $divisi !== '') {
            $rows = array_values(array_filter($rows, fn($r) => !$r['member_id'] && ($r['divisi'] ?? '') === $divisi));
        }
    }

    // ekspansi rentang valid_from..valid_to ke tanggal-tanggal bulan tsb
    $events = [];
    foreach ($rows as $r) {
        $from    = $r['valid_from'];
        $to      = $r['valid_to'] ?: date('Y-m-t', $monthStart);
        $startTs = max(strtotime($from), $monthStart);
        $endTs   = min(strtotime($to), $monthEnd);
        for ($t = $startTs; $t <= $endTs; $t = strtotime('+1 day', $t)) {
            $events[date('Y-m-d', $t)][] = $r;
        }
    }

    return ['events' => $events, 'monthStart' => $monthStart, 'year' => $year, 'month' => $month];
}

/**
 * Render grid kalender (7 kolom) + event per tanggal.
 * Chip: <Shift> · <target> ; penugasan per-orang ditandai tebal+garis bawah.
 */
function hq_render_calendar(array $events, int $monthStart): void
{
    $year  = (int) date('Y', $monthStart);
    $month = (int) date('n', $monthStart);
    $daysInMonth  = (int) date('t', $monthStart);
    $startWeekday = (int) date('w', $monthStart); // 0=Minggu
    $todayStr = today();

    $cells = [];
    for ($i = 0; $i < $startWeekday; $i++) $cells[] = null;
    for ($d = 1; $d <= $daysInMonth; $d++) $cells[] = $d;

    echo '<div class="calendar">';
    foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $wd) {
        echo '<div class="cal-cell head">' . $wd . '</div>';
    }
    foreach ($cells as $d) {
        if ($d === null) { echo '<div class="cal-cell"></div>'; continue; }
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $evs = $events[$dateStr] ?? [];
        echo '<div class="cal-cell' . ($dateStr === $todayStr ? ' today' : '') . '">';
        echo '<div class="dnum">' . $d . '</div>';
        foreach ($evs as $ev) {
            $title = $ev['sname'] . ' ' . substr($ev['start_time'], 0, 5) . '-' . substr($ev['end_time'], 0, 5)
                   . ' — ' . $ev['target'];
            echo '<div class="cal-event ' . (!empty($ev['isSelf']) ? 'self' : 'div') . '"'
               . ' style="background:' . e($ev['color']) . ';"'
               . ' title="' . e($title) . '">'
               . e($ev['sname']) . ' · ' . e($ev['target'])
               . '</div>';
        }
        echo '</div>';
    }
    echo '</div>';
}
