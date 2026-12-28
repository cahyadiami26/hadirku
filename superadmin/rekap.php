<?php
/**
 * HadirQu — Superadmin: Rekap Data Group
 * Ringkasan kehadiran per group untuk periode tertentu.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$groups = db_all("SELECT id, name FROM groups ORDER BY name");

$period = $_GET['period'] ?? 'bulanan';
$filterGroup = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;

// Tentukan rentang tanggal
$today = today();
$start = $end = $today;
if ($period === 'harian') { $start = $end = $today; }
elseif ($period === 'mingguan') { $start = date('Y-m-d', strtotime('monday this week')); $end = date('Y-m-d', strtotime('sunday this week')); }
elseif ($period === 'bulanan') { $start = date('Y-m-01'); $end = date('Y-m-t'); }
else { // custom
    $start = $_GET['start'] ?? $today;
    $end   = $_GET['end'] ?? $today;
}

$rows = [];
if ($_GET || true) {
    $gFilter = $filterGroup ? " AND g.id = $filterGroup" : '';
    // Ambil setiap group + hitung
    $gs = db_all("SELECT g.id, g.name FROM groups g WHERE 1=1 $gFilter ORDER BY g.name");
    foreach ($gs as $g) {
        $gid = (int) $g['id'];
        $cnt = function (string $sql, string $t = '', array $p = []) {
            $r = db_row($sql, $t, $p);
            return $r ? (int) $r['c'] : 0;
        };
        $members   = $cnt("SELECT COUNT(*) c FROM members WHERE group_id = ?", 'i', [$gid]);
        // hadir = anggota yg punya presensi masuk di rentang
        $hadir     = $cnt("SELECT COUNT(DISTINCT member_id) c FROM attendance
             WHERE group_id = ? AND direction='in' AND DATE(server_time) BETWEEN ? AND ?", 'iss', [$gid, $start, $end]);
        $terlambat = $cnt("SELECT COUNT(*) c FROM attendance
             WHERE group_id = ? AND status='terlambat' AND DATE(server_time) BETWEEN ? AND ?", 'iss', [$gid, $start, $end]);
        $ijin      = $cnt("SELECT COUNT(*) c FROM leave_requests
             WHERE group_id = ? AND status='approved' AND start_date <= ? AND end_date >= ?", 'iss', [$gid, $end, $start]);
        $alpha = max(0, $members - $hadir);
        $rows[] = [
            'name' => $g['name'], 'members' => $members, 'hadir' => $hadir,
            'terlambat' => $terlambat, 'ijin' => $ijin, 'alpha' => $alpha
        ];
    }
}

$pageTitle = 'Rekap Group';
$active = 'rekap';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom:18px;">
    <form method="get" class="row">
        <div class="field" style="margin:0;">
            <label>Group</label>
            <select name="group_id" onchange="this.form.submit()">
                <option value="0">Semua Group</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= $g['id'] ?>" <?= $filterGroup==$g['id']?'selected':'' ?>><?= e($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin:0;">
            <label>Periode</label>
            <select name="period" onchange="this.form.submit()">
                <option value="harian"   <?= $period==='harian'?'selected':'' ?>>Harian</option>
                <option value="mingguan" <?= $period==='mingguan'?'selected':'' ?>>Mingguan</option>
                <option value="bulanan"  <?= $period==='bulanan'?'selected':'' ?>>Bulanan</option>
                <option value="custom"   <?= $period==='custom'?'selected':'' ?>>Custom</option>
            </select>
        </div>
        <?php if ($period === 'custom'): ?>
            <div class="field" style="margin:0;"><label>Mulai</label><input type="date" name="start" value="<?= e($start) ?>" onchange="this.form.submit()"></div>
            <div class="field" style="margin:0;"><label>Sampai</label><input type="date" name="end" value="<?= e($end) ?>" onchange="this.form.submit()"></div>
        <?php endif; ?>
    </form>
    <p class="muted" style="margin:10px 0 0;">Periode: <b><?= e(tgl_id($start)) ?> – <?= e(tgl_id($end)) ?></b></p>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Group</th><th>Anggota</th><th>Hadir</th><th>Terlambat</th><th>Ijin</th><th>Alpha</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="empty">Belum ada group.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= e($r['name']) ?></b></td>
                    <td><?= $r['members'] ?></td>
                    <td><span class="badge green"><?= $r['hadir'] ?></span></td>
                    <td><span class="badge amber"><?= $r['terlambat'] ?></span></td>
                    <td><span class="badge blue"><?= $r['ijin'] ?></span></td>
                    <td><span class="badge red"><?= $r['alpha'] ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
