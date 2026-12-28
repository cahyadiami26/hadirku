<?php
/**
 * HadirQu — Superadmin: CRUD Data Admin Group
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$groups = db_all("SELECT id, name FROM groups ORDER BY name");
$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = null;
if ($action === 'edit' && $editId) {
    $edit = db_row("SELECT * FROM admins WHERE id = ?", 'i', [$editId]);
    if (!$edit) { $action = 'list'; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $gid      = (int) ($_POST['group_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($gid === 0 || $username === '' || $name === '') {
            $error = 'Group, username, dan nama wajib diisi.';
        } elseif (!$edit && $password === '') {
            $error = 'Password wajib diisi untuk admin baru.';
        } else {
            if ($edit) {
                $old = $edit;
                if ($password !== '') {
                    $hash = hash_pass($password);
                    db_query("UPDATE admins SET group_id=?, username=?, name=?, email=?, phone=?, password=? WHERE id=?",
                        'isssssi', [$gid, $username, $name, $email, $phone, $hash, $edit['id']]);
                } else {
                    db_query("UPDATE admins SET group_id=?, username=?, name=?, email=?, phone=? WHERE id=?",
                        'issssi', [$gid, $username, $name, $email, $phone, $edit['id']]);
                }
                log_activity('superadmin', $u['id'], 'update', 'admins', $edit['id'], $old,
                    ['group_id'=>$gid,'username'=>$username,'name'=>$name]);
            } else {
                $hash = hash_pass($password);
                $aid = db_insert("INSERT INTO admins (group_id, username, password, name, email, phone, created_by) VALUES (?,?,?,?,?,?,?)",
                    'isssssi', [$gid, $username, $hash, $name, $email, $phone, $u['id']]);
                log_activity('superadmin', $u['id'], 'create', 'admins', $aid,
                    null, ['group_id'=>$gid,'username'=>$username,'name'=>$name]);
            }
            redirect(BASE_URL . '/superadmin/admins.php');
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_row("SELECT * FROM admins WHERE id = ?", 'i', [$id]);
        if ($row) {
            db_query("DELETE FROM admins WHERE id = ?", 'i', [$id]);
            log_activity('superadmin', $u['id'], 'delete', 'admins', $id, $row, null);
        }
        redirect(BASE_URL . '/superadmin/admins.php');
    }
}

// Preserve input on validation error
$vals = $edit ?? [];
if (isset($error) && $_POST) {
    $vals['group_id'] = (int) ($_POST['group_id'] ?? 0);
    $vals['username'] = $_POST['username'] ?? '';
    $vals['name']     = $_POST['name'] ?? '';
    $vals['email']    = $_POST['email'] ?? '';
    $vals['phone']    = $_POST['phone'] ?? '';
}
$list = db_all("SELECT a.*, g.name AS group_name FROM admins a
                JOIN groups g ON g.id = a.group_id ORDER BY g.name, a.username");

$pageTitle = 'Admin Group';
$active = 'admins';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card" style="max-width:640px;margin-bottom:18px;">
        <h2><?= $edit ? 'Edit Admin' : 'Tambah Admin Group' ?></h2>
        <form method="post">
            <div class="field">
                <label>Group / Institusi *</label>
                <select name="group_id" required>
                    <option value="">— Pilih Group —</option>
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= $g['id'] ?>" <?= (($vals['group_id'] ?? 0)==$g['id'])?'selected':'' ?>><?= e($g['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Username *</label><input type="text" name="username" value="<?= e($vals['username'] ?? '') ?>" required></div>
                <div class="field"><label>Nama *</label><input type="text" name="name" value="<?= e($vals['name'] ?? '') ?>" required></div>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($vals['email'] ?? '') ?>"></div>
                <div class="field"><label>No. Telepon</label><input type="text" name="phone" value="<?= e($vals['phone'] ?? '') ?>"></div>
            </div>
            <div class="field">
                <label>Password <?= $edit ? '(kosongkan = tidak ubah)' : '*' ?></label>
                <input type="password" name="password" <?= $edit ? '' : 'required' ?> autocomplete="new-password">
            </div>
            <div class="row">
                <button class="btn" type="submit" name="save">Simpan</button>
                <a class="btn secondary" href="<?= e(BASE_URL) ?>/superadmin/admins.php">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Daftar Admin Group</h2>
    <a class="btn" href="<?= e(BASE_URL) ?>/superadmin/admins.php?action=add">+ Admin Baru</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Username</th><th>Nama</th><th>Group</th><th>Email</th><th>Telp</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="6" class="empty">Belum ada admin group.</td></tr>
            <?php else: foreach ($list as $a): ?>
                <tr>
                    <td><b><?= e($a['username']) ?></b></td>
                    <td><?= e($a['name']) ?></td>
                    <td><?= e($a['group_name']) ?></td>
                    <td class="muted"><?= e($a['email'] ?? '-') ?></td>
                    <td><?= e($a['phone'] ?? '-') ?></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?action=edit&id=<?= $a['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus admin ini?')">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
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
