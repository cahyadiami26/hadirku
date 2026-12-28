<?php
/**
 * HadirQu — Admin Group: Jadwal Kerja / Shift (calendar style)
 * - Template shift (CRUD)
 * - Penugasan shift ke individu atau divisi/bagian (dari master divisi)
 * - Kalender jadwal: menampilkan SEMUA bagian & per-orang, bisa difilter
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$allMembers = db_all("SELECT id, name FROM members WHERE group_id = ? ORDER BY name", 'i', [$gid]);
$divisions  = db_all("SELECT name FROM divisions WHERE group_id = ? ORDER BY name", 'i', [$gid]);
$shifts = db_all("SELECT * FROM schedules WHERE group_id = ? ORDER BY start_time", 'i', [$gid]);

// shift yang diedit?
$editShift = null;
if (isset($_GET['edit_shift'])) {
    $editShift = db_row("SELECT * FROM schedules WHERE id = ? AND group_id = ?", 'ii', [(int)$_GET['edit_shift'], $gid]);
}

// ---------- POST shift ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shift'])) {
    $name  = trim($_POST['name'] ?? '');
    $start = $_POST['start_time'] ?? '';
    $end   = $_POST['end_time'] ?? '';
    $bs    = $_POST['break_start'] ?? '';
    $be    = $_POST['break_end'] ?? '';
    $color = $_POST['color'] ?? '#3b82f6';
    if ($name === '' || !$start || !$end) { $error = 'Nama, jam masuk & keluar wajib diisi.'; }
    else {
        if ($editShift) {
            $old = $editShift;
            db_query("UPDATE schedules SET name=?,start_time=?,end_time=?,break_start=?,break_end=?,color=? WHERE id=? AND group_id=?",
                'ssssssi', [$name,$start,$end,$bs,$be,$color,$editShift['id'],$gid]);
            log_activity('admin',$u['id'],'update','schedules',$editShift['id'],$old,['name'=>$name],$gid);
        } else {
            $id = db_insert("INSERT INTO schedules (group_id,name,start_time,end_time,break_start,break_end,color,created_by) VALUES (?,?,?,?,?,?,?,?)",
                'issssssi', [$gid,$name,$start,$end,$bs,$be,$color,$u['id']]);
            log_activity('admin',$u['id'],'create','schedules',$id,null,['name'=>$name],$gid);
        }
        redirect(BASE_URL . '/admin/schedules.php');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_shift'])) {
    $id = (int)($_POST['shift_id'] ?? 0);
    db_query("DELETE FROM schedules WHERE id=? AND group_id=?", 'ii', [$id, $gid]);
    db_query("DELETE FROM schedule_assignments WHERE schedule_id=?", 'i', [$id]);
    log_activity('admin',$u['id'],'delete','schedules',$id,null,null,$gid);
    redirect(BASE_URL . '/admin/schedules.php');
}

// ---------- POST assignment ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assign'])) {
    $sid   = (int)($_POST['schedule_id'] ?? 0);
    $type  = $_POST['target_type'] ?? 'member';
    $mid   = (int)($_POST['member_id'] ?? 0);
    $div   = trim($_POST['divisi'] ?? '');
    $vf    = $_POST['valid_from'] ?? '';
    $vt    = $_POST['valid_to'] ?? '';
    if ($sid === 0 || !$vf) { $error = 'Pilih shift dan tanggal mulai.'; }
    elseif ($type === 'member' && $mid === 0) { $error = 'Pilih anggota.'; }
    elseif ($type === 'divisi' && $div === '') { $error = 'Pilih divisi/bagian.'; }
    else {
        if ($type === 'divisi') {
            // validasi divisi berasal dari master
            $chk = db_row("SELECT name FROM divisions WHERE group_id = ? AND name = ?", 'is', [$gid, $div]);
            if (!$chk) { $error = 'Divisi tidak ditemukan di master divisi. Tambahkan dulu di menu Divisi.'; $div = ''; }
        }
        if (!isset($error)) {
            $memberId = $type === 'member' ? $mid : null;
            $divisi   = $type === 'divisi' ? $div : null;
            db_insert("INSERT INTO schedule_assignments (group_id,schedule_id,member_id,divisi,valid_from,valid_to,created_by) VALUES (?,?,?,?,?,?,?)",
                'iiisssi', [$gid,$sid,$memberId,$divisi,$vf,$vt ?: null,$u['id']]);
            log_activity('admin',$u['id'],'create','schedule_assignments',null,null,['schedule_id'=>$sid,'member_id'=>$memberId,'divisi'=>$divisi],$gid);
            redirect(BASE_URL . '/admin/schedules.php');
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assign'])) {
    $id = (int)($_POST['assign_id'] ?? 0);
    db_query("DELETE FROM schedule_assignments WHERE id=? AND group_id=?", 'ii', [$id, $gid]);
    log_activity('admin',$u['id'],'delete','schedule_assignments',$id,null,null,$gid);
    redirect(BASE_URL . '/admin/schedules.php');
}

$assignments = db_all("SELECT sa.*, s.name AS sname, s.color, s.start_time, s.end_time,
                              m.name AS mname
                       FROM schedule_assignments sa
                       JOIN schedules s ON s.id = sa.schedule_id
                       LEFT JOIN members m ON m.id = sa.member_id
                       WHERE sa.group_id = ? ORDER BY sa.valid_from DESC", 'i', [$gid]);

// ---------- Kalender (SEMUA bagian & per-orang, dengan filter) ----------
$year  = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m');
if ($month < 1) { $month = 12; $year--; } if ($month > 12) { $month = 1; $year++; }

// filter: all | d:<divisi> | m:<member_id>
$filter = $_GET['filter'] ?? 'all';
$filterSelMember = 0; $filterSelDivisi = '';
if (strpos($filter, 'm:') === 0)  $filterSelMember  = (int) substr($filter, 2);
if (strpos($filter, 'd:') === 0)  $filterSelDivisi  = urldecode(substr($filter, 2));

$monthStart = mktime(0,0,0,$month,1,$year);
$monthEnd   = mktime(0,0,0,$month+1,0,$year);

$calEvents = [];
if ($filterSelMember) {
    // filter per-orang: jadwal individu + jadwal divisi yang mengikat anggota tsb
    $mem = db_row("SELECT * FROM members WHERE id=? AND group_id=?", 'ii', [$filterSelMember, $gid]);
    $rows = $mem ? db_all("SELECT sa.*, s.name sname, s.color, s.start_time, s.end_time
                           FROM schedule_assignments sa JOIN schedules s ON s.id=sa.schedule_id
                           WHERE sa.group_id=? AND (sa.member_id=? OR sa.divisi=?)",
                           'iis', [$gid, $filterSelMember, $mem['divisi'] ?? '']) : [];
    foreach ($rows as &$r) {
        $r['isSelf'] = (bool) $r['member_id'];
        $r['target'] = $r['member_id'] ? $mem['name'] : ($r['divisi'] ?? '');
    }
    unset($r);
} else {
    // SEMUA jadwal (semua bagian + per-orang)
    $rows = db_all("SELECT sa.*, s.name sname, s.color, s.start_time, s.end_time, m.name mname
                    FROM schedule_assignments sa
                    JOIN schedules s ON s.id = sa.schedule_id
                    LEFT JOIN members m ON m.id = sa.member_id
                    WHERE sa.group_id = ?", 'i', [$gid]);
    foreach ($rows as &$r) {
        $r['target'] = $r['member_id'] ? $r['mname'] : $r['divisi'];
        $r['isSelf'] = (bool) $r['member_id'];
    }
    unset($r);
    if ($filterSelDivisi !== '') {
        $rows = array_values(array_filter($rows, fn($r) => !$r['member_id'] && ($r['divisi'] ?? '') === $filterSelDivisi));
    }
}

foreach ($rows as $r) {
    $from = $r['valid_from'];
    $to   = $r['valid_to'] ?: date('Y-m-t', $monthStart);
    $startTs = max(strtotime($from), $monthStart);
    $endTs   = min(strtotime($to),  $monthEnd);
    for ($t = $startTs; $t <= $endTs; $t = strtotime('+1 day', $t)) {
        $d = date('Y-m-d', $t);
        $calEvents[$d][] = $r;
    }
}

$pageTitle = 'Jadwal / Shift';
$active = 'schedule';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="grid grid-2">
    <!-- Shift templates -->
    <div class="card">
        <h2>Template Shift</h2>
        <form method="post" class="form-row">
            <div class="grid grid-2">
                <div class="field"><label>Nama Shift</label><input type="text" name="name" value="<?= e($editShift['name'] ?? '') ?>" placeholder="Pagi"></div>
                <div class="field"><label>Warna</label><input type="color" name="color" value="<?= e($editShift['color'] ?? '#3b82f6') ?>" style="height:42px;padding:2px;"></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Jam Masuk</label><input type="time" name="start_time" value="<?= e($editShift['start_time'] ?? '') ?>" required></div>
                <div class="field"><label>Jam Keluar</label><input type="time" name="end_time" value="<?= e($editShift['end_time'] ?? '') ?>" required></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Istirahat Mulai</label><input type="time" name="break_start" value="<?= e($editShift['break_start'] ?? '') ?>"></div>
                <div class="field"><label>Istirahat Selesai</label><input type="time" name="break_end" value="<?= e($editShift['break_end'] ?? '') ?>"></div>
            </div>
            <button class="btn" type="submit" name="save_shift"><?= $editShift ? 'Update Shift' : 'Tambah Shift' ?></button>
            <?php if ($editShift): ?><a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/schedules.php">Batal</a><?php endif; ?>
        </form>
        <div class="divider"></div>
        <table class="data">
            <thead><tr><th>Shift</th><th>Waktu</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($shifts)): ?><tr><td colspan="3" class="empty">Belum ada shift.</td></tr><?php else: foreach ($shifts as $s): ?>
                <tr>
                    <td><span class="badge" style="background:<?= e($s['color']) ?>;color:#fff;"><?= e($s['name']) ?></span></td>
                    <td class="muted"><?= e(substr($s['start_time'],0,5)) ?>–<?= e(substr($s['end_time'],0,5)) ?></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?edit_shift=<?= $s['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus shift?')">
                            <input type="hidden" name="shift_id" value="<?= $s['id'] ?>">
                            <button class="btn small danger" type="submit" name="delete_shift">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Assignments -->
    <div class="card">
        <h2>Penugasan Jadwal</h2>
        <form method="post" class="form-row">
            <div class="field">
                <label>Shift</label>
                <select name="schedule_id" required>
                    <option value="">— Pilih Shift —</option>
                    <?php foreach ($shifts as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?> (<?= e(substr($s['start_time'],0,5)) ?>-<?= e(substr($s['end_time'],0,5)) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Terapkan ke</label>
                <select name="target_type" id="targetType" onchange="document.getElementById('memberBox').style.display=this.value==='member'?'block':'none';document.getElementById('divBox').style.display=this.value==='divisi'?'block':'none';">
                    <option value="member">Individu (Anggota)</option>
                    <option value="divisi">Divisi / Bagian</option>
                </select>
            </div>
            <div class="field" id="memberBox"><label>Anggota</label>
                <select name="member_id"><option value="0">— Pilih Anggota —</option><?php foreach ($allMembers as $am): ?><option value="<?= $am['id'] ?>"><?= e($am['name']) ?></option><?php endforeach; ?></select>
            </div>
            <div class="field" id="divBox" style="display:none;">
                <label>Divisi / Bagian</label>
                <select name="divisi">
                    <option value="">— Pilih Divisi —</option>
                    <?php foreach ($divisions as $dv): ?><option value="<?= e($dv['name']) ?>"><?= e($dv['name']) ?></option><?php endforeach; ?>
                </select>
                <span class="hint">Daftar dari menu <a href="<?= e(BASE_URL) ?>/admin/divisions.php">Divisi / Bagian</a>.</span>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Berlaku Mulai</label><input type="date" name="valid_from" required></div>
                <div class="field"><label>Sampai (opsional)</label><input type="date" name="valid_to"></div>
            </div>
            <button class="btn" type="submit" name="save_assign">Tetapkan Jadwal</button>
        </form>
        <div class="divider"></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Shift</th><th>Target</th><th>Berlaku</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($assignments)): ?><tr><td colspan="4" class="empty">Belum ada penugasan.</td></tr><?php else: foreach ($assignments as $a): ?>
                    <tr>
                        <td><span class="badge" style="background:<?= e($a['color']) ?>;color:#fff;"><?= e($a['sname']) ?></span></td>
                        <td><?= $a['member_id'] ? e($a['mname']) : '<span class="badge gray">Divisi: '.e($a['divisi']).'</span>' ?></td>
                        <td class="muted"><?= e(tgl_id($a['valid_from'])) ?><?= $a['valid_to']?' – '.e(tgl_id($a['valid_to'])):'' ?></td>
                        <td class="actions">
                            <form method="post" style="display:inline;" onsubmit="return confirm('Hapus penugasan?')">
                                <input type="hidden" name="assign_id" value="<?= $a['id'] ?>">
                                <button class="btn small danger" type="submit" name="delete_assign">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Calendar: semua bagian & per-orang -->
<div class="card" style="margin-top:18px;">
    <div class="page-head">
        <h2 style="margin:0;">Kalender Jadwal — <?= e(nama_bulan_id($month) . ' ' . $year) ?></h2>
        <form method="get" class="row">
            <a class="btn secondary" href="?filter=<?= urlencode($filter) ?>&y=<?= $month==1?$year-1:$year ?>&m=<?= $month==1?12:$month-1 ?>">‹</a>
            <a class="btn secondary" href="?filter=<?= urlencode($filter) ?>&y=<?= $month==12?$year+1:$year ?>&m=<?= $month==12?1:$month+1 ?>">›</a>
            <select name="filter" onchange="this.form.submit()">
                <option value="all" <?= $filter==='all'?'selected':'' ?>>Semua Bagian &amp; Orang</option>
                <?php foreach ($divisions as $dv): ?>
                    <option value="d:<?= e($dv['name']) ?>" <?= $filterSelDivisi===$dv['name']?'selected':'' ?>>Divisi: <?= e($dv['name']) ?></option>
                <?php endforeach; ?>
                <?php foreach ($allMembers as $am): ?>
                    <option value="m:<?= $am['id'] ?>" <?= $filterSelMember===(int)$am['id']?'selected':'' ?>>Orang: <?= e($am['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php
    $daysInMonth = (int)date('t', $monthStart);
    $startWeekday = (int)date('w', $monthStart); // 0=Sun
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
            $isToday = $dateStr === $todayStr;
        ?>
            <div class="cal-cell <?= $isToday?'today':'' ?>">
                <div class="dnum"><?= $d ?></div>
                <?php foreach ($evs as $ev): ?>
                    <div class="cal-event <?= !empty($ev['isSelf'])?'self':'div' ?>"
                         style="background:<?= e($ev['color']) ?>;"
                         title="<?= e(($ev['sname']).' '.substr($ev['start_time'],0,5).'-'.substr($ev['end_time'],0,5).' — '.$ev['target']) ?>">
                        <?= e($ev['sname']) ?> · <?= e($ev['target']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="muted" style="margin-top:10px;">Chip <b>tebal + garis bawah</b> = penugasan per orang; lainnya = per divisi. Gunakan dropdown untuk memfilter per divisi atau per orang.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
