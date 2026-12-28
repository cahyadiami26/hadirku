<?php
/**
 * HadirQu — Dashboard Superadmin
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$r = db_row("SELECT COUNT(*) c FROM groups");            $totalGroups   = $r ? (int)$r['c'] : 0;
$r = db_row("SELECT COUNT(*) c FROM admins");            $totalAdmins   = $r ? (int)$r['c'] : 0;
$r = db_row("SELECT COUNT(*) c FROM members");          $totalMembers  = $r ? (int)$r['c'] : 0;
$r = db_row("SELECT COUNT(*) c FROM terminals");         $totalTerminals= $r ? (int)$r['c'] : 0;
$recent = db_all("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 8");

$pageTitle = 'Dashboard Superadmin';
$active = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
    <div class="stat indigo"><div class="label">Total Group</div><div class="value"><?= $totalGroups ?></div><div class="sub">Institusi terdaftar</div></div>
    <div class="stat green"><div class="label">Admin Group</div><div class="value"><?= $totalAdmins ?></div><div class="sub">Pengelola group</div></div>
    <div class="stat amber"><div class="label">Anggota</div><div class="value"><?= $totalMembers ?></div><div class="sub">Karyawan seluruh group</div></div>
    <div class="stat"><div class="label">Terminal</div><div class="value"><?= $totalTerminals ?></div><div class="sub">ESP32 terdaftar</div></div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <h2>Aksi Cepat</h2>
        <div class="row">
            <a class="btn" href="<?= e(BASE_URL) ?>/superadmin/groups.php">+ Group Baru</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/superadmin/admins.php">Kelola Admin</a>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/superadmin/settings.php">Seting Sistem</a>
        </div>
        <div class="divider"></div>
        <p class="muted">Gunakan menu di samping untuk mengelola group, admin, melihat anggota, dan rekap kehadiran lintas group.</p>
    </div>
    <div class="card">
        <h2>Aktivitas Terbaru</h2>
        <?php if (empty($recent)): ?>
            <div class="empty">Belum ada aktivitas.</div>
        <?php else: ?>
            <table class="data">
                <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $a): ?>
                    <tr>
                        <td class="muted"><?= e(tgl_id($a['created_at'], true)) ?></td>
                        <td><?= e(ucfirst($a['actor_type'])) ?> #<?= e($a['actor_id'] ?? '-') ?></td>
                        <td><span class="badge blue"><?= e($a['action']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
