<?php
/**
 * HadirQu — Admin Group: Master Divisi / Bagian
 * Dipakai sebagai pilihan divisi pada form anggota & penugasan shift per divisi.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = null;
if ($action === 'edit' && $editId) {
    $edit = db_row("SELECT * FROM divisions WHERE id = ? AND group_id = ?", 'ii', [$editId, $gid]);
    if (!$edit) $action = 'list';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $error = 'Nama divisi wajib diisi.';
        } else {
            $dup = db_row("SELECT id FROM divisions WHERE group_id = ? AND name = ? AND id <> ?",
                'isi', [$gid, $name, $edit ? $edit['id'] : 0]);
            if ($dup) {
                $error = 'Divisi dengan nama itu sudah ada.';
            } else {
                if ($edit) {
                    $old = $edit;
                    db_query("UPDATE divisions SET name=? WHERE id=? AND group_id=?", 'sii', [$name, $edit['id'], $gid]);
                    log_activity('admin', $u['id'], 'update', 'divisions', $edit['id'], ['name'=>$old['name']], ['name'=>$name], $gid);
                } else {
                    $did = db_insert("INSERT INTO divisions (group_id, name, created_by) VALUES (?,?,?)",
                        'isi', [$gid, $name, $u['id']]);
                    log_activity('admin', $u['id'], 'create', 'divisions', $did, null, ['name'=>$name], $gid);
                }
                redirect(BASE_URL . '/admin/divisions.php');
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_row("SELECT * FROM divisions WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
        if ($row) {
            db_query("DELETE FROM divisions WHERE id = ? AND group_id = ?", 'ii', [$id, $gid]);
            log_activity('admin', $u['id'], 'delete', 'divisions', $id, ['name'=>$row['name']], null, $gid);
        }
        redirect(BASE_URL . '/admin/divisions.php');
    }
}

$vals = $edit ?? [];
if (isset($error) && $_POST) $vals['name'] = $_POST['name'] ?? '';

// daftar + jumlah anggota yang memakai nama divisi ini
$list = db_all("SELECT d.*,
                       (SELECT COUNT(*) FROM members m WHERE m.group_id = d.group_id AND m.divisi = d.name) AS used
                FROM divisions d WHERE d.group_id = ? ORDER BY d.name", 'i', [$gid]);

$pageTitle = 'Divisi / Bagian';
$active = 'divisions';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card" style="max-width:480px;margin-bottom:18px;">
    <h2><?= $edit ? 'Edit Divisi' : 'Tambah Divisi' ?></h2>
    <form method="post">
        <div class="field">
            <label>Nama Divisi / Bagian *</label>
            <input type="text" name="name" value="<?= e($vals['name'] ?? '') ?>" placeholder="Produksi" required>
        </div>
        <div class="row">
            <button class="btn" type="submit" name="save">Simpan</button>
            <a class="btn secondary" href="<?= e(BASE_URL) ?>/admin/divisions.php">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Master Divisi / Bagian</h2>
    <a class="btn" href="<?= e(BASE_URL) ?>/admin/divisions.php?action=add">+ Divisi Baru</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Nama Divisi</th><th>Dipakai Anggota</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="3" class="empty">Belum ada divisi. Tambahkan agar bisa dipilih pada form anggota & penugasan shift.</td></tr>
            <?php else: foreach ($list as $d): ?>
                <tr>
                    <td><b><?= e($d['name']) ?></b></td>
                    <td><span class="badge <?= $d['used'] ? 'blue' : 'gray' ?>"><?= (int) $d['used'] ?> anggota</span></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?action=edit&id=<?= $d['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus divisi ini? (Anggota tidak ikut terhapus, hanya label divisinya)')">
                            <input type="hidden" name="id" value="<?= $d['id'] ?>">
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
