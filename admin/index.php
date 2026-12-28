<?php
/**
 * HadirQu — Dashboard Admin Group
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$g  = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$gid]);
$gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);

$r = db_row("SELECT COUNT(*) c FROM members WHERE group_id = ?", 'i', [$gid]);   $members = $r ? (int)$r['c'] : 0;
$maxMembers = !empty($g['max_members']) ? (int) $g['max_members'] : null;
$r = db_row("SELECT COUNT(*) c FROM terminals WHERE group_id = ?", 'i', [$gid]); $terminals = $r ? (int)$r['c'] : 0;
$today = today();
$r = db_row("SELECT COUNT(DISTINCT member_id) c FROM attendance WHERE group_id = ? AND DATE(server_time) = ?", 'is', [$gid, $today]);
$todayIn = $r ? (int)$r['c'] : 0;
$r = db_row("SELECT COUNT(*) c FROM leave_requests WHERE group_id = ? AND status = 'pending'", 'i', [$gid]);
$pending = $r ? (int)$r['c'] : 0;

// Kalender jadwal (semua bagian & per-orang) — bulan berjalan, bisa dinavigasi
$calYear  = isset($_GET['cy']) ? (int) $_GET['cy'] : (int) date('Y');
$calMonth = isset($_GET['cm']) ? (int) $_GET['cm'] : (int) date('n');
$cal = hq_calendar_events($gid, ['year' => $calYear, 'month' => $calMonth]);
$calPrev = http_build_query(['cy' => $cal['month'] == 1  ? $cal['year'] - 1 : $cal['year'], 'cm' => $cal['month'] == 1  ? 12 : $cal['month'] - 1]);
$calNext = http_build_query(['cy' => $cal['month'] == 12 ? $cal['year'] + 1 : $cal['year'], 'cm' => $cal['month'] == 12 ? 1  : $cal['month'] + 1]);

$pageTitle = 'Dashboard ' . ($g ? $g['name'] : 'Admin');
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
    <div class="stat indigo"><div class="label">Anggota</div><div class="value"><?= $members ?><?= $maxMembers ? ' / ' . $maxMembers : '' ?></div><div class="sub">Karyawan group<?= $maxMembers ? ' · maksimum ' . $maxMembers : ' · tanpa batasan' ?></div></div>
    <div class="stat"><div class="label">Terminal</div><div class="value"><?= $terminals ?></div><div class="sub">ESP32 aktif</div></div>
    <div class="stat green"><div class="label">Hadir Hari Ini</div><div class="value"><?= $todayIn ?></div><div class="sub"><?= e(tgl_id($today)) ?></div></div>
    <div class="stat amber"><div class="label">Ijin Pending</div><div class="value"><?= $pending ?></div><div class="sub">Menunggu approval</div></div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <h2>Profil Group</h2>
        <p><b><?= e($g['name'] ?? '-') ?></b></p>
        <p class="muted"><?= e($g['address'] ?? '-') ?></p>
        <p class="muted">Telp: <?= e($g['phone'] ?? '-') ?></p>
        <div class="divider"></div>
        <p class="muted">Toleransi keterlambatan: <b><?= e($gs['tolerance_minutes'] ?? 0) ?> menit</b></p>
        <p class="muted">Mode presensi: <b><?= e(ucfirst($gs['presence_mode'] ?? 'both')) ?></b></p>
    </div>
    <div class="card">
        <h2>Aksi Cepat</h2>
        <div class="row">
            <a class="btn" href="<?= e(BASE_URL) ?>/admin/terminals.php">Seting Terminal</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/schedules.php">Jadwal/Shift</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/members.php">Data Anggota</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/rekap.php">Rekap</a>
        </div>
        <div class="divider"></div>
        <p class="muted">Pastikan terminal sudah terdaftar (HWID) dan seting presensi/geofence sudah sesuai sebelum karyawan mulai presensi.</p>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="page-head">
        <h2 style="margin:0;">Kalender Jadwal — <?= e(nama_bulan_id($cal['month']) . ' ' . $cal['year']) ?></h2>
        <div class="row">
            <a class="btn secondary" href="?<?= e($calPrev) ?>">‹</a>
            <a class="btn secondary" href="?<?= e($calNext) ?>">›</a>
        </div>
    </div>
    <?php hq_render_calendar($cal['events'], $cal['monthStart']); ?>
    <p class="muted" style="margin-top:10px;">Semua bagian &amp; per-orang. Chip <b>tebal + garis bawah</b> = penugasan per orang; lainnya = per divisi. Kelola di <a href="<?= e(BASE_URL) ?>/admin/schedules.php">Jadwal/Shift</a>.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
