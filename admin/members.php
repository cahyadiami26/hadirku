<?php
/**
 * HadirQu — Admin Group: CRUD Data Anggota / Karyawan
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

// Kuota anggota (diatur superadmin per group; NULL = tak terbatas)
$cntRow = db_row("SELECT COUNT(*) c FROM members WHERE group_id = ?", 'i', [$gid]);
$totalMembers = $cntRow ? (int) $cntRow['c'] : 0;
$grow = db_row("SELECT max_members FROM groups WHERE id = ?", 'i', [$gid]);
$maxMembers = ($grow && $grow['max_members']) ? (int) $grow['max_members'] : null;

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = null;
if ($action === 'edit' && $editId) {
    $edit = db_row("SELECT * FROM members WHERE id = ? AND group_id = ?", 'ii', [$editId, $gid]);
    if (!$edit) $action = 'list';
}

// daftar anggota untuk pilihan atasan + master divisi
$allMembers = db_all("SELECT id, name, divisi FROM members WHERE group_id = ? ORDER BY name", 'i', [$gid]);
$divisions  = db_all("SELECT name FROM divisions WHERE group_id = ? ORDER BY name", 'i', [$gid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $name     = trim($_POST['name'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $jabatan  = trim($_POST['jabatan'] ?? '');
        $divisi   = trim($_POST['divisi'] ?? '');
        $atasan   = (int) ($_POST['atasan_id'] ?? 0);
        $rfid1    = strtoupper(trim($_POST['rfid1'] ?? ''));
        $rfid2    = strtoupper(trim($_POST['rfid2'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($name === '') { $error = 'Nama wajib diisi.'; }
        elseif (!$edit && $password === '') { $error = 'Password login wajib diisi untuk anggota baru.'; }
        elseif (!$edit && $maxMembers !== null && $totalMembers >= $maxMembers) {
            $error = "Kuota anggota penuh (maksimum {$maxMembers} anggota). Hapus anggota atau minta superadmin menaikkan kuota.";
        }
        else {
            // cek duplikat rfid dalam group
            if ($rfid1 !== '') {
                $d = db_row("SELECT id FROM members WHERE group_id=? AND (rfid1=? OR rfid2=?) AND id<>?", 'issi', [$gid, $rfid1, $rfid1, $edit ? $edit['id'] : 0]);
                if ($d) $error = 'RFID1 sudah dipakai anggota lain.';
            }
            if (!isset($error) && $rfid2 !== '') {
                $d = db_row("SELECT id FROM members WHERE group_id=? AND (rfid1=? OR rfid2=?) AND id<>?", 'issi', [$gid, $rfid2, $rfid2, $edit ? $edit['id'] : 0]);
                if ($d) $error = 'RFID2 sudah dipakai anggota lain.';
            }
            // Atasan: 0/kosong = tanpa atasan (NULL) — kolom FK hanya menerima NULL, bukan 0.
            // Atasan harus anggota group yang sama & bukan diri sendiri.
            $atasanId = null;
            if (!isset($error) && $atasan > 0) {
                $chk = db_row("SELECT id FROM members WHERE id = ? AND group_id = ?", 'ii', [$atasan, $gid]);
                if (!$chk) {
                    $error = 'Atasan yang dipilih tidak ditemukan di group ini.';
                } elseif ($edit && $atasan === (int) $edit['id']) {
                    $error = 'Anggota tidak dapat menjadi atasan dirinya sendiri.';
                } else {
                    $atasanId = $atasan;
                }
            }
            if (!isset($error)) {
                if ($edit) {
                    $old = $edit;
                    if ($password !== '') {
                        $hash = hash_pass($password);
                        db_query("UPDATE members SET name=?,address=?,phone=?,email=?,jabatan=?,divisi=?,atasan_id=?,rfid1=?,rfid2=?,password=? WHERE id=? AND group_id=?",
                            'ssssssisssi', [$name,$address,$phone,$email,$jabatan,$divisi,$atasanId,$rfid1,$rfid2,$hash,$edit['id'],$gid]);
                    } else {
                        db_query("UPDATE members SET name=?,address=?,phone=?,email=?,jabatan=?,divisi=?,atasan_id=?,rfid1=?,rfid2=? WHERE id=? AND group_id=?",
                            'ssssssissi', [$name,$address,$phone,$email,$jabatan,$divisi,$atasanId,$rfid1,$rfid2,$edit['id'],$gid]);
                    }
                    log_activity('admin', $u['id'], 'update', 'members', $edit['id'], $old, ['name'=>$name,'rfid1'=>$rfid1], $gid);
                } else {
                    $hash = hash_pass($password);
                    $mid = db_insert("INSERT INTO members (group_id,name,address,phone,email,jabatan,divisi,atasan_id,rfid1,rfid2,password,created_by)
                                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                        'issssssisssi', [$gid,$name,$address,$phone,$email,$jabatan,$divisi,$atasanId,$rfid1,$rfid2,$hash,$u['id']]);
                    log_activity('admin', $u['id'], 'create', 'members', $mid, null, ['name'=>$name,'rfid1'=>$rfid1], $gid);
                }
                redirect(BASE_URL . '/admin/members.php');
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_row("SELECT * FROM members WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
        if ($row) {
            db_query("DELETE FROM members WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
            log_activity('admin', $u['id'], 'delete', 'members', $id, $row, null, $gid);
        }
        redirect(BASE_URL . '/admin/members.php');
    }
}

$vals = $edit ?? [];
if (isset($error) && $_POST) {
    foreach (['name','address','phone','email','jabatan','divisi','rfid1','rfid2'] as $k) $vals[$k] = $_POST[$k] ?? '';
    $vals['atasan_id'] = (int) ($_POST['atasan_id'] ?? 0);
}

$list = db_all("SELECT m.*, a.name AS atasan_name FROM members m
                LEFT JOIN members a ON a.id = m.atasan_id
                WHERE m.group_id = ? ORDER BY m.name", 'i', [$gid]);

$pageTitle = 'Data Anggota';
$active = 'members';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card" style="max-width:720px;margin-bottom:18px;">
    <h2><?= $edit ? 'Edit Anggota' : 'Tambah Anggota' ?></h2>
    <form method="post">
        <div class="grid grid-2">
            <div class="field"><label>Nama *</label><input type="text" name="name" value="<?= e($vals['name'] ?? '') ?>" required></div>
            <div class="field"><label>Jabatan</label><input type="text" name="jabatan" value="<?= e($vals['jabatan'] ?? '') ?>" placeholder="Staff"></div>
        </div>
        <div class="field"><label>Alamat</label><textarea name="address"><?= e($vals['address'] ?? '') ?></textarea></div>
        <div class="grid grid-2">
            <div class="field"><label>No. Telepon</label><input type="text" name="phone" value="<?= e($vals['phone'] ?? '') ?>"></div>
            <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($vals['email'] ?? '') ?>"></div>
        </div>
        <div class="grid grid-2">
            <div class="field">
                <label>Divisi / Bagian</label>
                <select name="divisi">
                    <option value="">— Tidak ada —</option>
                    <?php
                    $curDiv = $vals['divisi'] ?? '';
                    $inMaster = false;
                    foreach ($divisions as $dv):
                        if ($curDiv !== '' && $curDiv === $dv['name']) $inMaster = true; ?>
                        <option value="<?= e($dv['name']) ?>" <?= $curDiv===$dv['name']?'selected':'' ?>><?= e($dv['name']) ?></option>
                    <?php endforeach;
                    if ($curDiv !== '' && !$inMaster): // nilai lama yang belum ada di master tetap tampil ?>
                        <option value="<?= e($curDiv) ?>" selected><?= e($curDiv) ?> (lama)</option>
                    <?php endif; ?>
                </select>
                <span class="hint">Kelola daftar di menu <a href="<?= e(BASE_URL) ?>/admin/divisions.php">Divisi / Bagian</a>.</span>
            </div>
            <div class="field">
                <label>Atasan Langsung</label>
                <select name="atasan_id">
                    <option value="0">— Tidak ada —</option>
                    <?php foreach ($allMembers as $am): ?>
                        <?php if ($edit && $am['id'] == $edit['id']) continue; ?>
                        <option value="<?= $am['id'] ?>" <?= (($vals['atasan_id'] ?? 0)==$am['id'])?'selected':'' ?>><?= e($am['name']) ?><?= $am['divisi']?' ('.$am['divisi'].')':'' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label>RFID 1</label><input type="text" name="rfid1" value="<?= e($vals['rfid1'] ?? '') ?>" placeholder="UID kartu"></div>
            <div class="field"><label>RFID 2</label><input type="text" name="rfid2" value="<?= e($vals['rfid2'] ?? '') ?>" placeholder="UID kartu cadangan"></div>
        </div>
        <div class="field"><label>Password Login <?= $edit ? '(kosongkan = tak ubah)' : '*' ?></label>
            <input type="password" name="password" <?= $edit ? '' : 'required' ?> autocomplete="new-password">
            <span class="hint">Digunakan karyawan login ke PWA / Android.</span>
        </div>
        <div class="row">
            <button class="btn" type="submit" name="save">Simpan</button>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/members.php">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Daftar Anggota
        <?php if ($maxMembers): ?>
            <span class="badge <?= $totalMembers >= $maxMembers ? 'red' : 'blue' ?>"><?= $totalMembers ?> / <?= $maxMembers ?></span>
        <?php else: ?>
            <span class="badge blue"><?= $totalMembers ?></span>
        <?php endif; ?>
    </h2>
    <a class="btn" href="<?= e(BASE_URL) ?>/admin/members.php?action=add">+ Anggota Baru</a>
</div>
<?php if ($maxMembers && $totalMembers >= $maxMembers): ?>
<div class="alert error">Kuota anggota penuh (<?= $totalMembers ?> / <?= $maxMembers ?>). Penambahan anggota baru dinonaktifkan — hapus anggota atau minta superadmin menaikkan kuota.</div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Nama</th><th>Jabatan</th><th>Divisi</th><th>Telp</th><th>Atasan</th><th>RFID</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="7" class="empty">Belum ada anggota.</td></tr>
            <?php else: foreach ($list as $m): ?>
                <tr>
                    <td><b><?= e($m['name']) ?></b></td>
                    <td><?= e($m['jabatan'] ?? '-') ?></td>
                    <td><?= e($m['divisi'] ?? '-') ?></td>
                    <td><?= e($m['phone'] ?? '-') ?></td>
                    <td class="muted"><?= e($m['atasan_name'] ?? '-') ?></td>
                    <td class="muted"><?= e(($m['rfid1'] ?? '') . ($m['rfid2'] ? ' / '.$m['rfid2'] : '')) ?></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?action=edit&id=<?= $m['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus anggota ini?')">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button class="btn small danger" type="submit" name="delete">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
