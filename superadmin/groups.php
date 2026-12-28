<?php
/**
 * HadirQu — Superadmin: CRUD Data Group (institusi)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = null;
if ($action === 'edit' && $editId) {
    $edit = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$editId]);
    if (!$edit) { $action = 'list'; }
}

// ---------- Handle POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $name    = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        // Kuota maksimum anggota: kosong = tak terbatas (NULL)
        $maxRaw  = trim($_POST['max_members'] ?? '');
        $maxMembers = ($maxRaw === '') ? null : (int) $maxRaw;

        if ($name === '') {
            $error = 'Nama group wajib diisi.';
        } elseif ($maxRaw !== '' && $maxMembers < 1) {
            $error = 'Maksimum anggota harus angka ≥ 1 — atau kosongkan untuk tak terbatas.';
        } else {
            $logo = $edit ? $edit['logo'] : null;
            // Upload logo bila ada
            if (!empty($_FILES['logo']['name'])) {
                $up = upload_image($_FILES['logo'], UPLOADS_PATH . '/logos', MAX_LOGO_SIZE, ALLOWED_IMG, 'logo');
                if ($up === false) {
                    $error = 'Gagal upload logo (format/tidak didukung/terlalu besar).';
                } else {
                    // hapus logo lama
                    if ($edit && $edit['logo'] && file_exists(UPLOADS_PATH . '/logos/' . $edit['logo'])) {
                        @unlink(UPLOADS_PATH . '/logos/' . $edit['logo']);
                    }
                    $logo = $up;
                }
            }

            if (!isset($error)) {
                if ($edit) {
                    $old = $edit;
                    db_query("UPDATE groups SET name=?, address=?, phone=?, logo=?, max_members=? WHERE id=?",
                        'ssssii', [$name, $address, $phone, $logo, $maxMembers, $edit['id']]);
                    log_activity('superadmin', $u['id'], 'update', 'groups', $edit['id'], $old,
                        ['name'=>$name,'address'=>$address,'phone'=>$phone,'logo'=>$logo,'max_members'=>$maxMembers]);
                } else {
                    $gid = db_insert("INSERT INTO groups (name, address, phone, logo, max_members, created_by) VALUES (?,?,?,?,?,?)",
                        'ssssii', [$name, $address, $phone, $logo, $maxMembers, $u['id']]);
                    // buat group_settings dengan selfie_quality dari global default
                    $sq = (int) get_global('selfie_quality', 70);
                    db_query("INSERT INTO group_settings (group_id, selfie_quality) VALUES (?,?)", 'ii', [$gid, $sq]);
                    log_activity('superadmin', $u['id'], 'create', 'groups', $gid,
                        null, ['name'=>$name,'address'=>$address,'phone'=>$phone,'max_members'=>$maxMembers]);
                }
                redirect(BASE_URL . '/superadmin/groups.php');
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $row = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$id]);
        if ($row) {
            if ($row['logo'] && file_exists(UPLOADS_PATH . '/logos/' . $row['logo'])) {
                @unlink(UPLOADS_PATH . '/logos/' . $row['logo']);
            }
            // group_settings ikut terhapus (FK cascade)
            db_query("DELETE FROM groups WHERE id = ?", 'i', [$id]);
            log_activity('superadmin', $u['id'], 'delete', 'groups', $id, $row, null);
        }
        redirect(BASE_URL . '/superadmin/groups.php');
    }
}

// ---------- List ----------
// Preserve input on validation error
$vals = $edit ?? [];
if (isset($error) && $_POST) {
    $vals['name']    = $_POST['name'] ?? '';
    $vals['address'] = $_POST['address'] ?? '';
    $vals['phone']   = $_POST['phone'] ?? '';
    $vals['max_members'] = $_POST['max_members'] ?? '';
}
$list = db_all("SELECT g.*, (SELECT COUNT(*) FROM members m WHERE m.group_id=g.id) AS members,
                       (SELECT COUNT(*) FROM admins a WHERE a.group_id=g.id) AS admins,
                       (SELECT COUNT(*) FROM terminals t WHERE t.group_id=g.id) AS terminals
                FROM groups g ORDER BY g.name");

$pageTitle = 'Data Group';
$active = 'groups';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card" style="max-width:640px;margin-bottom:18px;">
        <h2><?= $edit ? 'Edit Group' : 'Tambah Group' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <div class="field">
                <label>Nama Institusi / Group *</label>
                <input type="text" name="name" value="<?= e($vals['name'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label>Alamat</label>
                <textarea name="address"><?= e($vals['address'] ?? '') ?></textarea>
            </div>
            <div class="field">
                <label>Nomor Telepon</label>
                <input type="text" name="phone" value="<?= e($vals['phone'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Maksimum Anggota</label>
                <input type="number" name="max_members" min="1" value="<?= e($vals['max_members'] ?? '') ?>" placeholder="Tak terbatas">
                <span class="hint">Kuota anggota untuk group ini. Kosongkan = tanpa batasan. Saat kuota penuh, admin group tidak bisa menambah anggota baru.</span>
            </div>
            <div class="field">
                <label>Logo (kop laporan)</label>
                <?php if (!empty($edit['logo'])): ?>
                    <p><img src="<?= e(UPLOADS_URL . '/logos/' . $edit['logo']) ?>" style="max-height:60px;border-radius:8px;"></p>
                <?php endif; ?>
                <input type="file" name="logo" accept="image/*">
                <span class="hint">JPG/PNG/WebP, maks 2 MB.</span>
            </div>
            <div class="row">
                <button class="btn" type="submit" name="save">Simpan</button>
                <a class="btn secondary" href="<?= e(BASE_URL) ?>/superadmin/groups.php">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Daftar Group</h2>
    <a class="btn" href="<?= e(BASE_URL) ?>/superadmin/groups.php?action=add">+ Group Baru</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Logo</th><th>Nama</th><th>Alamat</th><th>Telp</th><th>Anggota / Maks</th><th>Admin</th><th>Terminal</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($list)): ?>
                <tr><td colspan="8" class="empty">Belum ada group.</td></tr>
            <?php else: foreach ($list as $g): ?>
                <tr>
                    <td><?= $g['logo'] ? '<img src="'.e(UPLOADS_URL.'/logos/'.$g['logo']).'" style="height:32px;border-radius:6px;">' : '<span class="muted">—</span>' ?></td>
                    <td><b><?= e($g['name']) ?></b></td>
                    <td class="muted"><?= e(mb_strimwidth($g['address'] ?? '', 0, 40, '…')) ?></td>
                    <td><?= e($g['phone'] ?? '-') ?></td>
                    <td>
                        <b><?= (int)$g['members'] ?></b> / <?= $g['max_members'] ? (int)$g['max_members'] : '∞' ?>
                        <?php if ($g['max_members'] && (int)$g['members'] >= (int)$g['max_members']): ?>
                            <span class="badge red">Penuh</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$g['admins'] ?></td>
                    <td><?= (int)$g['terminals'] ?></td>
                    <td class="actions">
                        <a class="btn small secondary" href="?action=edit&id=<?= $g['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus group ini? Data terkait (anggota, kehadiran) ikut terhapus.')">
                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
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
