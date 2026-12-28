<?php
/**
 * HadirQu — Dashboard Karyawan
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$gid = (int) $u['group_id'];
$mid = (int) $u['id'];

$m = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);
$today = today();

// Status presensi hari ini
$in  = db_row("SELECT * FROM attendance WHERE group_id = ? AND member_id = ? AND direction='in' AND DATE(server_time)=? ORDER BY server_time DESC LIMIT 1", 'iis', [$gid, $mid, $today]);
$out = db_row("SELECT * FROM attendance WHERE group_id = ? AND member_id = ? AND direction='out' AND DATE(server_time)=? ORDER BY server_time DESC LIMIT 1", 'iis', [$gid, $mid, $today]);

// Jadwal hari ini
$scheduleToday = db_all(
    "SELECT s.* FROM schedule_assignments sa
     JOIN schedules s ON s.id = sa.schedule_id
     WHERE sa.group_id = ? AND (sa.member_id = ? OR sa.divisi = ?)
       AND sa.valid_from <= ? AND (sa.valid_to IS NULL OR sa.valid_to >= ?)
     ORDER BY s.start_time",
    'iisss', [$gid, $mid, $m['divisi'] ?? '', $today, $today]
);

// Ijin pending/saya
$r = db_row("SELECT COUNT(*) c FROM leave_requests WHERE member_id = ? AND status='pending'", 'i', [$mid]);
$myPending = $r ? (int)$r['c'] : 0;

// Pengajuan bawahan menunggu approval (jika saya atasan)
$r2 = db_row("SELECT COUNT(*) c FROM leave_requests lr JOIN members m ON m.id = lr.member_id
              WHERE lr.group_id = ? AND m.atasan_id = ? AND lr.status = 'pending'", 'ii', [$gid, $mid]);
$approvalsPending = $r2 ? (int)$r2['c'] : 0;

// Kalender jadwal pribadi (individu + divisi yang mengikat saya)
$calYear  = isset($_GET['cy']) ? (int) $_GET['cy'] : (int) date('Y');
$calMonth = isset($_GET['cm']) ? (int) $_GET['cm'] : (int) date('n');
$cal = hq_calendar_events($gid, ['year' => $calYear, 'month' => $calMonth, 'member' => $m]);
$calPrev = http_build_query(['cy' => $cal['month'] == 1  ? $cal['year'] - 1 : $cal['year'], 'cm' => $cal['month'] == 1  ? 12 : $cal['month'] - 1]);
$calNext = http_build_query(['cy' => $cal['month'] == 12 ? $cal['year'] + 1 : $cal['year'], 'cm' => $cal['month'] == 12 ? 1  : $cal['month'] + 1]);

$pageTitle = 'Halo, ' . ($m['name'] ?? $u['name']);
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-3">
    <div class="stat <?= $in ? 'green' : 'amber' ?>">
        <div class="label">Masuk</div>
        <div class="value"><?= $in ? e(date('H:i', strtotime($in['server_time']))) : '--:--' ?></div>
        <div class="sub"><?= $in ? e(ucfirst($in['type'])) . ($in['status']==='terlambat'?' · Terlambat':'') : 'Belum presensi' ?></div>
    </div>
    <div class="stat">
        <div class="label">Pulang</div>
        <div class="value"><?= $out ? e(date('H:i', strtotime($out['server_time']))) : '--:--' ?></div>
        <div class="sub"><?= $out ? e(ucfirst($out['type'])) : 'Belum presensi' ?></div>
    </div>
    <div class="stat indigo">
        <div class="label">Ijin Pending</div>
        <div class="value"><?= $myPending ?></div>
        <div class="sub">Pengajuan saya</div>
    </div>
    <?php if ($approvalsPending > 0): ?>
    <div class="stat amber">
        <div class="label">Menunggu Approval</div>
        <div class="value"><?= $approvalsPending ?></div>
        <div class="sub"><a href="<?= e(BASE_URL) ?>/karyawan/approvals.php" style="color:inherit;">Proses sekarang →</a></div>
    </div>
    <?php endif; ?>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <h2>Jadwal Hari Ini (<?= e(tgl_id($today)) ?>)</h2>
        <?php if (empty($scheduleToday)): ?>
            <div class="empty">Tidak ada jadwal.</div>
        <?php else: foreach ($scheduleToday as $s): ?>
            <div class="row" style="margin-bottom:8px;">
                <span class="badge blue" style="background:<?= e($s['color']) ?>;color:#fff;"><?= e($s['name']) ?></span>
                <span class="muted"><?= e(substr($s['start_time'],0,5)) ?> – <?= e(substr($s['end_time'],0,5)) ?></span>
            </div>
        <?php endforeach; endif; ?>
        <div class="divider"></div>
        <a class="btn" href="<?= e(BASE_URL) ?>/karyawan/presensi.php">⊕ Catat Presensi</a>
    </div>
    <div class="card">
        <h2>Profil</h2>
        <p><b><?= e($m['name'] ?? '-') ?></b></p>
        <p class="muted"><?= e($m['jabatan'] ?? '-') ?> · <?= e($m['divisi'] ?? '-') ?></p>
        <p class="muted">Telp: <?= e($m['phone'] ?? '-') ?></p>
        <div class="divider"></div>
        <div class="row">
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/karyawan/attendance.php">Kehadiran</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/karyawan/leave.php">Ajukan Ijin</a>
        </div>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="page-head">
        <h2 style="margin:0;">Kalender Jadwal Saya — <?= e(nama_bulan_id($cal['month']) . ' ' . $cal['year']) ?></h2>
        <div class="row">
            <a class="btn secondary" href="?<?= e($calPrev) ?>">‹</a>
            <a class="btn secondary" href="?<?= e($calNext) ?>">›</a>
        </div>
    </div>
    <?php hq_render_calendar($cal['events'], $cal['monthStart']); ?>
    <p class="muted" style="margin-top:10px;">Gabungan jadwal individu &amp; jadwal divisi Anda. Detail di menu <a href="<?= e(BASE_URL) ?>/karyawan/schedule.php">Jadwal</a>.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
