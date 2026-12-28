<?php
/**
 * HadirQu — Karyawan: Kalender Jadwal Kerja Saya
 * (jadwal individual + jadwal divisi)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$mid = (int) $u['id'];

$mem = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);

$year = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m');
if ($month < 1) { $month = 12; $year--; } if ($month > 12) { $month = 1; $year++; }

$calEvents = [];
$rows = db_all("SELECT sa.*, s.name, s.color, s.start_time, s.end_time, s.break_start, s.break_end
                FROM schedule_assignments sa JOIN schedules s ON s.id = sa.schedule_id
                WHERE sa.group_id = ? AND (sa.member_id = ? OR sa.divisi = ?)",
    'iisi', [(int)$u['group_id'], $mid, $mem['divisi'] ?? '']);

$monthEnd = date('Y-m-t', mktime(0,0,0,$month,1,$year));
foreach ($rows as $r) {
    $from = $r['valid_from'];
    $to   = $r['valid_to'] ?: $monthEnd;
    $startTs = max(strtotime($from), mktime(0,0,0,$month,1,$year));
    $endTs   = min(strtotime($to),  mktime(0,0,0,$month+1,0,$year));
    for ($t = $startTs; $t <= $endTs; $t = strtotime('+1 day', $t)) {
        $d = date('Y-m-d', $t);
        $calEvents[$d][] = $r;
    }
}

$pageTitle = 'Jadwal Saya';
$active = 'schedule';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="page-head">
        <h2 style="margin:0;">Kalender Jadwal — <?= e(date('F Y', mktime(0,0,0,$month,1,$year))) ?></h2>
        <div class="row">
            <a class="btn secondary" href="?y=<?= $month==1?$year-1:$year ?>&m=<?= $month==1?12:$month-1 ?>">‹</a>
            <a class="btn secondary" href="?y=<?= $month==12?$year+1:$year ?>&m=<?= $month==12?1:$month+1 ?>">›</a>
        </div>
    </div>

    <?php
    $first = mktime(0,0,0,$month,1,$year);
    $daysInMonth = (int)date('t', $first);
    $startWeekday = (int)date('w', $first);
    $cells = [];
    for ($i=0;$i<$startWeekday;$i++) $cells[] = null;
    for ($d=1;$d<=$daysInMonth;$d++) $cells[] = $d;
    $todayStr = today();
    ?>
    <div class="calendar">
        <?php foreach (['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $wd): ?><div class="cal-cell head"><?= $wd ?></div><?php endforeach; ?>
        <?php foreach ($cells as $d):
            if ($d === null) { echo '<div class="cal-cell"></div>'; continue; }
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $evs = $calEvents[$dateStr] ?? [];
        ?>
            <div class="cal-cell <?= $dateStr===$todayStr?'today':'' ?>">
                <div class="dnum"><?= $d ?></div>
                <?php foreach ($evs as $ev): ?>
                    <div class="cal-event" style="background:<?= e($ev['color']) ?>;" title="<?= e($ev['name'].' '.substr($ev['start_time'],0,5).'-'.substr($ev['end_time'],0,5)) ?>">
                        <?= e($ev['name']) ?> <?= e(substr($ev['start_time'],0,5)) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (empty($calEvents)): ?><div class="empty">Belum ada jadwal yang ditetapkan untuk Anda.</div><?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
