<?php
/**
 * HadirQu — Helper Rekap Kehadiran
 * Digunakan oleh admin/rekap.php (tampilan web) & admin/print.php (PDF).
 */
require_once __DIR__ . '/functions.php';

/**
 * Hitung jumlah hari kerja (Senin–Jumat) dalam rentang.
 */
function count_weekdays(string $start, string $end): int
{
    $c = 0;
    for ($t = strtotime($start); $t <= strtotime($end); $t = strtotime('+1 day', $t)) {
        $w = (int) date('w', $t);
        if ($w >= 1 && $w <= 5) $c++;
    }
    return $c;
}

/**
 * Ambil data rekap per anggota untuk periode tertentu.
 *
 * @return array{group:array, period:array, rows:array, totals:array}
 */
function get_rekap_data(int $gid, string $start, string $end, ?int $memberId = null): array
{
    $cnt = function (string $sql, string $t = '', array $p = []) {
        $r = db_row($sql, $t, $p);
        return $r ? (int) $r['c'] : 0;
    };

    $whereMem = $memberId ? "AND id = $memberId" : '';
    $members = db_all("SELECT id, name, jabatan, divisi FROM members WHERE group_id = ? $whereMem ORDER BY name", 'i', [$gid]);

    $weekdays = count_weekdays($start, $end);
    $rows = [];
    $tot = ['hadir' => 0, 'terlambat' => 0, 'ijin' => 0, 'sakit' => 0, 'alpha' => 0];

    foreach ($members as $m) {
        $mid = (int) $m['id'];
        $hadir     = $cnt("SELECT COUNT(*) c FROM attendance WHERE group_id=? AND member_id=? AND direction='in' AND DATE(server_time) BETWEEN ? AND ?", 'iiss', [$gid, $mid, $start, $end]);
        $terlambat = $cnt("SELECT COUNT(*) c FROM attendance WHERE group_id=? AND member_id=? AND status='terlambat' AND DATE(server_time) BETWEEN ? AND ?", 'iiss', [$gid, $mid, $start, $end]);
        $ijin      = $cnt("SELECT COUNT(*) c FROM leave_requests WHERE group_id=? AND member_id=? AND status='approved' AND type IN ('ijin','cuti') AND start_date <= ? AND end_date >= ?", 'iiss', [$gid, $mid, $end, $start]);
        $sakit     = $cnt("SELECT COUNT(*) c FROM leave_requests WHERE group_id=? AND member_id=? AND status='approved' AND type='sakit' AND start_date <= ? AND end_date >= ?", 'iiss', [$gid, $mid, $end, $start]);
        $alpha     = max(0, $weekdays - $hadir);

        $rows[] = [
            'name'      => $m['name'],
            'jabatan'   => $m['jabatan'] ?? '-',
            'divisi'    => $m['divisi'] ?? '-',
            'hadir'     => $hadir,
            'terlambat' => $terlambat,
            'ijin'      => $ijin,
            'sakit'     => $sakit,
            'alpha'     => $alpha,
            'kehadiran' => $weekdays ? round($hadir / $weekdays * 100) : 0,
        ];
        $tot['hadir']     += $hadir;
        $tot['terlambat'] += $terlambat;
        $tot['ijin']      += $ijin;
        $tot['sakit']     += $sakit;
        $tot['alpha']     += $alpha;
    }

    $group = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$gid]);
    return [
        'group'  => $group,
        'period' => ['start' => $start, 'end' => $end, 'weekdays' => $weekdays],
        'rows'   => $rows,
        'totals' => $tot,
    ];
}
