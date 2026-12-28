<?php
/**
 * HadirQu — Admin Group: Rekap Kehadiran
 * Harian / Mingguan / Bulanan / Custom, per anggota atau keseluruhan.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/rekap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$period = $_GET['period'] ?? 'bulanan';
$memberId = isset($_GET['member_id']) ? (int) $_GET['member_id'] : 0;
$today = today();

if ($period === 'harian')   { $start = $end = $today; }
elseif ($period === 'mingguan') { $start = date('Y-m-d', strtotime('monday this week')); $end = date('Y-m-d', strtotime('sunday this week')); }
elseif ($period === 'bulanan')  { $start = date('Y-m-01'); $end = date('Y-m-t'); }
else { $start = $_GET['start'] ?? $today; $end = $_GET['end'] ?? $today; }

$data = get_rekap_data($gid, $start, $end, $memberId ?: null);

// Detail presensi (jika anggota dipilih)
$detail = [];
if ($memberId) {
    $detail = db_all("SELECT a.*, m.name FROM attendance a JOIN members m ON m.id=a.member_id
                      WHERE a.group_id=? AND a.member_id=? AND DATE(a.server_time) BETWEEN ? AND ?
                      ORDER BY a.server_time DESC", 'iiss', [$gid, $memberId, $start, $end]);
}

$members = db_all("SELECT id, name FROM members WHERE group_id = ? ORDER BY name", 'i', [$gid]);

// bangun query string untuk tombol cetak
$qs = http_build_query(['period'=>$period,'start'=>$start,'end'=>$end,'member_id'=>$memberId]);

$pageTitle = 'Rekap Kehadiran';
$active = 'rekap';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom:18px;">
    <form method="get" class="row">
        <div class="field" style="margin:0;">
            <label>Periode</label>
            <select name="period" onchange="this.form.submit()">
                <option value="harian"   <?= $period==='harian'?'selected':'' ?>>Harian</option>
                <option value="mingguan" <?= $period==='mingguan'?'selected':'' ?>>Mingguan</option>
                <option value="bulanan"  <?= $period==='bulanan'?'selected':'' ?>>Bulanan</option>
                <option value="custom"   <?= $period==='custom'?'selected':'' ?>>Custom</option>
            </select>
        </div>
        <div class="field" style="margin:0;">
            <label>Anggota</label>
            <select name="member_id" onchange="this.form.submit()">
                <option value="0">Semua Anggota</option>
                <?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>" <?= $memberId==$m['id']?'selected':'' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php if ($period === 'custom'): ?>
            <div class="field" style="margin:0;"><label>Mulai</label><input type="date" name="start" value="<?= e($start) ?>" onchange="this.form.submit()"></div>
            <div class="field" style="margin:0;"><label>Sampai</label><input type="date" name="end" value="<?= e($end) ?>" onchange="this.form.submit()"></div>
        <?php endif; ?>
        <div class="field" style="margin:0;align-self:flex-end;">
            <a class="btn" href="<?= e(BASE_URL) ?>/admin/print.php?<?= e($qs) ?>" target="_blank">⎙ Cetak PDF</a>
        </div>
    </form>
    <p class="muted" style="margin:10px 0 0;">Periode: <b><?= e(tgl_id($start)) ?> – <?= e(tgl_id($end)) ?></b> · Hari kerja: <?= $data['period']['weekdays'] ?></p>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Anggota</th><th>Jabatan</th><th>Hadir</th><th>Terlambat</th><th>Ijin</th><th>Sakit</th><th>Alpha</th><th>% Kehadiran</th></tr></thead>
            <tbody>
            <?php if (empty($data['rows'])): ?>
                <tr><td colspan="8" class="empty">Tidak ada data.</td></tr>
            <?php else: foreach ($data['rows'] as $r): ?>
                <tr>
                    <td><b><?= e($r['name']) ?></b></td>
                    <td class="muted"><?= e($r['jabatan']) ?></td>
                    <td><span class="badge green"><?= $r['hadir'] ?></span></td>
                    <td><span class="badge amber"><?= $r['terlambat'] ?></span></td>
                    <td><span class="badge blue"><?= $r['ijin'] ?></span></td>
                    <td><?= $r['sakit'] ?></td>
                    <td><span class="badge red"><?= $r['alpha'] ?></span></td>
                    <td><?= $r['kehadiran'] ?>%</td>
                </tr>
            <?php endforeach; endif; ?>
            <?php if (!empty($data['rows'])): ?>
                <tr style="font-weight:700;background:var(--slate-50);">
                    <td colspan="2">TOTAL</td>
                    <td><?= $data['totals']['hadir'] ?></td>
                    <td><?= $data['totals']['terlambat'] ?></td>
                    <td><?= $data['totals']['ijin'] ?></td>
                    <td><?= $data['totals']['sakit'] ?></td>
                    <td><?= $data['totals']['alpha'] ?></td>
                    <td></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($memberId && !empty($detail)): ?>
<div class="card" style="margin-top:18px;">
    <h2>Detail Presensi — <?= e($members[array_search($memberId, array_column($members,'id'))]['name'] ?? '') ?></h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Waktu</th><th>Masuk/Keluar</th><th>Via</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($detail as $d): ?>
                <tr>
                    <td><?= e(tgl_id($d['server_time'], true)) ?></td>
                    <td><?= $d['direction']==='in'?'Masuk':'Pulang' ?></td>
                    <td><?= $d['type']==='terminal'?'Terminal'.($d['rfid']?' ('.$d['rfid'].')':''):'Ponsel' ?></td>
                    <td><span class="badge <?= $d['status']==='terlambat'?'amber':'green' ?>"><?= e(ucfirst($d['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
