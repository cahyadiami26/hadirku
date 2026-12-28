<?php
/**
 * HadirQu — Admin Group: CRUD Terminal Presensi (ESP32)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = null;
if ($action === 'edit' && $editId) {
    $edit = db_row("SELECT * FROM terminals WHERE id = ? AND group_id = ?", 'ii', [$editId, $gid]);
    if (!$edit) $action = 'list';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $hwid     = strtoupper(trim($_POST['hwid'] ?? ''));
        $name     = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $status   = $_POST['status'] === 'active' ? 'active' : 'inactive';

        if (!valid_hwid($hwid)) {
            $error = 'HWID harus 4 digit heksadesimal (contoh: A1B2).';
        } elseif ($name === '') {
            $error = 'Nama terminal wajib diisi.';
        } else {
            // cek duplikat hwid (di luar record yg diedit)
            $dup = db_row("SELECT id FROM terminals WHERE hwid = ? AND id <> ?", 'si', [$hwid, $edit ? $edit['id'] : 0]);
            if ($dup) {
                $error = 'HWID sudah terdaftar pada terminal lain.';
            } else {
                if ($edit) {
                    $old = $edit;
                    db_query("UPDATE terminals SET hwid=?, name=?, location=?, status=? WHERE id=? AND group_id=?",
                        'ssssii', [$hwid, $name, $location, $status, $edit['id'], $gid]);
                    log_activity('admin', $u['id'], 'update', 'terminals', $edit['id'], $old,
                        ['hwid'=>$hwid,'name'=>$name], $gid);
                } else {
                    $tid = db_insert("INSERT INTO terminals (group_id, hwid, name, location, status, created_by) VALUES (?,?,?,?,?,?)",
                        'issssi', [$gid, $hwid, $name, $location, $status, $u['id']]);
                    log_activity('admin', $u['id'], 'create', 'terminals', $tid,
                        null, ['hwid'=>$hwid,'name'=>$name], $gid);
                }
                redirect(BASE_URL . '/admin/terminals.php');
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_row("SELECT * FROM terminals WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
        if ($row) {
            db_query("DELETE FROM terminals WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
            log_activity('admin', $u['id'], 'delete', 'terminals', $id, $row, null, $gid);
        }
        redirect(BASE_URL . '/admin/terminals.php');
    }
}

$vals = $edit ?? [];
if (isset($error) && $_POST) {
    $vals['hwid'] = strtoupper($_POST['hwid'] ?? '');
    $vals['name'] = $_POST['name'] ?? '';
    $vals['location'] = $_POST['location'] ?? '';
    $vals['status'] = $_POST['status'] ?? 'active';
}
$list = db_all("SELECT * FROM terminals WHERE group_id = ? ORDER BY name", 'i', [$gid]);

$pageTitle = 'Terminal Presensi';
$active = 'terminals';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card" style="max-width:560px;margin-bottom:18px;">
        <h2><?= $edit ? 'Edit Terminal' : 'Daftarkan Terminal' ?></h2>
        <p class="muted">HWID diatur di program ESP32 (4 digit heksadesimal). Setelah terminal tap RFID, server mencocokkan HWID → group ini.</p>
        <form method="post">
            <div class="field">
                <label>Hardware ID (HWID) *</label>
                <input type="text" name="hwid" maxlength="4" value="<?= e($vals['hwid'] ?? '') ?>" placeholder="A1B2" required>
                <span class="hint">4 digit hex, contoh: 1A2B</span>
            </div>
            <div class="field"><label>Nama Terminal *</label><input type="text" name="name" value="<?= e($vals['name'] ?? '') ?>" placeholder="Gerbang Utama" required></div>
            <div class="field"><label>Lokasi</label><input type="text" name="location" value="<?= e($vals['location'] ?? '') ?>" placeholder="Lobby"></div>
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="active" <?= ($vals['status'] ?? 'active')==='active'?'selected':'' ?>>Aktif</option>
                    <option value="inactive" <?= ($vals['status'] ?? '')==='inactive'?'selected':'' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="row">
                <button class="btn" type="submit" name="save">Simpan</button>
                <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/terminals.php">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Daftar Terminal</h2>
    <a class="btn" href="<?= e(BASE_URL) ?>/admin/terminals.php?action=add">+ Terminal Baru</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>HWID</th><th>Nama</th><th>Lokasi</th><th>Status</th><th>Terakhir Online</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="6" class="empty">Belum ada terminal. Daftarkan HWID ESP32 Anda.</td></tr>
            <?php else: foreach ($list as $t): ?>
                <tr>
                    <td><b><?= e($t['hwid']) ?></b></td>
                    <td><?= e($t['name']) ?></td>
                    <td class="muted"><?= e($t['location'] ?? '-') ?></td>
                    <td><span class="badge <?= $t['status']==='active'?'green':'gray' ?>"><?= $t['status']==='active'?'Aktif':'Nonaktif' ?></span></td>
                    <td class="muted"><?= $t['last_seen'] ? e(tgl_id($t['last_seen'], true)) : '—' ?></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?action=edit&id=<?= $t['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus terminal ini?')">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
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
