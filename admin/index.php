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
$r = db_row("SELECT COUNT(*) c FROM terminals WHERE group_id = ?", 'i', [$gid]); $terminals = $r ? (int)$r['c'] : 0;
$today = today();
$r = db_row("SELECT COUNT(DISTINCT member_id) c FROM attendance WHERE group_id = ? AND DATE(server_time) = ?", 'is', [$gid, $today]);
$todayIn = $r ? (int)$r['c'] : 0;
$r = db_row("SELECT COUNT(*) c FROM leave_requests WHERE group_id = ? AND status = 'pending'", 'i', [$gid]);
$pending = $r ? (int)$r['c'] : 0;

$pageTitle = 'Dashboard ' . ($g ? $g['name'] : 'Admin');
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
    <div class="stat indigo"><div class="label">Anggota</div><div class="value"><?= $members ?></div><div class="sub">Karyawan group</div></div>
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
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
