<?php
/**
 * HadirQu — Superadmin: Lihat Data Anggota (read-only, lintas group)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$groups = db_all("SELECT id, name FROM groups ORDER BY name");
$filterGroup = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;

$where = $filterGroup ? "WHERE m.group_id = $filterGroup" : '';
$list = db_all("SELECT m.*, g.name AS group_name,
                       (SELECT COUNT(*) FROM attendance a WHERE a.member_id = m.id) AS presensi
                FROM members m
                JOIN groups g ON g.id = m.group_id
                $where
                ORDER BY g.name, m.name");

$pageTitle = 'Anggota Group';
$active = 'members';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <h2 style="margin:0;">Daftar Anggota</h2>
    <form method="get" class="row">
        <select name="group_id" onchange="this.form.submit()">
            <option value="0">Semua Group</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= $g['id'] ?>" <?= $filterGroup==$g['id']?'selected':'' ?>><?= e($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Group</th><th>Nama</th><th>Jabatan</th><th>Divisi</th><th>Telp</th><th>RFID</th><th>Presensi</th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="7" class="empty">Belum ada anggota.</td></tr>
            <?php else: foreach ($list as $m): ?>
                <tr>
                    <td><?= e($m['group_name']) ?></td>
                    <td><b><?= e($m['name']) ?></b></td>
                    <td><?= e($m['jabatan'] ?? '-') ?></td>
                    <td><?= e($m['divisi'] ?? '-') ?></td>
                    <td><?= e($m['phone'] ?? '-') ?></td>
                    <td class="muted"><?= e(($m['rfid1'] ?? '') . ($m['rfid2'] ? ' / '.$m['rfid2'] : '')) ?></td>
                    <td><?= (int)$m['presensi'] ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <p class="muted" style="margin-top:12px;">CRUD lengkap data anggota dilakukan oleh Admin Group masing-masing.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
