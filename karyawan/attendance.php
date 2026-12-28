<?php
/**
 * HadirQu — Karyawan: Riwayat Kehadiran Saya
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$mid = (int) $u['id'];

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to   = $_GET['to'] ?? today();

$rows = db_all("SELECT * FROM attendance WHERE member_id = ? AND DATE(server_time) BETWEEN ? AND ?
                ORDER BY server_time DESC LIMIT 200", 'iss', [$mid, $from, $to]);

// pengajuan approved di rentang (untuk konteks ijin/sakit)
$leaves = db_all("SELECT * FROM leave_requests WHERE member_id = ? AND status='approved' AND start_date <= ? AND end_date >= ?",
    'iss', [$mid, $to, $from]);

$pageTitle = 'Kehadiran Saya';
$active = 'attendance';
require_once __DIR__ . '/../includes/header.php';
$flash = get_flash();
if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:18px;">
    <form method="get" class="row">
        <div class="field" style="margin:0;"><label>Dari</label><input type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="field" style="margin:0;"><label>Sampai</label><input type="date" name="to" value="<?= e($to) ?>"></div>
        <div class="field" style="margin:0;align-self:flex-end;"><button class="btn" type="submit">Tampilkan</button></div>
    </form>
</div>

<div class="card">
    <h2>Riwayat Presensi</h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Waktu</th><th>Masuk/Keluar</th><th>Via</th><th>Status</th><th>Lokasi/Foto</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="5" class="empty">Belum ada presensi pada rentang ini.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(tgl_id($r['server_time'], true)) ?></td>
                    <td><span class="badge <?= $r['direction']==='in'?'blue':'gray' ?>"><?= $r['direction']==='in'?'Masuk':'Pulang' ?></span></td>
                    <td><?= $r['type']==='terminal'?'Terminal RFID':'Ponsel' ?></td>
                    <td><span class="badge <?= $r['status']==='terlambat'?'amber':'green' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td class="muted">
                        <?php if ($r['photo']): ?>
                            <a href="<?= e(UPLOADS_URL . '/selfies/' . $r['photo']) ?>" target="_blank">📷 Foto</a>
                        <?php elseif ($r['latitude']): ?>
                            📍 GPS (<?= e($r['latitude']) ?>, <?= e($r['longitude']) ?>)
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($leaves)): ?>
<div class="card" style="margin-top:18px;">
    <h2>Pengajuan Disetujui (rentang ini)</h2>
    <table class="data">
        <thead><tr><th>Jenis</th><th>Tanggal</th><th>Alasan</th></tr></thead>
        <tbody>
        <?php foreach ($leaves as $l): ?>
            <tr>
                <td><span class="badge blue"><?= e(ucfirst($l['type'])) ?></span></td>
                <td><?= e(tgl_id($l['start_date'])) ?> – <?= e(tgl_id($l['end_date'])) ?></td>
                <td class="muted"><?= e($l['reason'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
