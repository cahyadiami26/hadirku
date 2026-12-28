<?php
/**
 * HadirQu — Admin Group: Perubahan Data Kartu Anggota (RFID)
 * Perubahan dicatat di card_changes (IMMUTABLE) dan TIDAK mengubah data kehadiran.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$members = db_all("SELECT id, name, rfid1, rfid2 FROM members WHERE group_id = ? ORDER BY name", 'i', [$gid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_card'])) {
    $mid    = (int)($_POST['member_id'] ?? 0);
    $field  = $_POST['field'] === 'rfid2' ? 'rfid2' : 'rfid1';
    $newVal = strtoupper(trim($_POST['new_value'] ?? ''));
    $reason = trim($_POST['reason'] ?? '');
    $mem = db_row("SELECT * FROM members WHERE id = ? AND group_id = ?", 'ii', [$mid, $gid]);
    if (!$mem) { $error = 'Anggota tidak ditemukan.'; }
    elseif ($newVal === '') { $error = 'Nilai RFID baru wajib diisi.'; }
    else {
        // cek unik di group (kecuali milik anggota itu sendiri)
        $dup = db_row("SELECT id FROM members WHERE group_id=? AND (rfid1=? OR rfid2=?) AND id<>?", 'issi', [$gid, $newVal, $newVal, $mid]);
        if ($dup) { $error = 'RFID sudah dipakai anggota lain.'; }
        else {
            $oldVal = $mem[$field];
            // catat log IMMUTABLE (tetap tersimpan meski member nanti dihapus)
            db_insert("INSERT INTO card_changes (group_id, member_id, field, old_value, new_value, reason, changed_by)
                       VALUES (?,?,?,?,?,?,?)", 'iiisssi',
                [$gid, $mid, $field, $oldVal, $newVal, $reason, $u['id']]);
            // perbarui kartu anggota (TIDAK mengubah kehadiran yg sudah tercatat)
            db_query("UPDATE members SET $field = ? WHERE id = ? AND group_id = ?", 'sii', [$newVal, $mid, $gid]);
            log_activity('admin', $u['id'], 'update', 'card_changes', $mid, ['field'=>$field,'old'=>$oldVal], ['field'=>$field,'new'=>$newVal], $gid);
            $saved = true;
            $members = db_all("SELECT id, name, rfid1, rfid2 FROM members WHERE group_id = ? ORDER BY name", 'i', [$gid]);
        }
    }
}

$history = db_all("SELECT c.*, m.name AS member_name
                   FROM card_changes c JOIN members m ON m.id = c.member_id
                   WHERE c.group_id = ? ORDER BY c.created_at DESC LIMIT 50", 'i', [$gid]);

$pageTitle = 'Perubahan Kartu';
$active = 'cards';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($saved)): ?><div class="alert success">Perubahan kartu dicatat (log immutable) & kartu anggota diperbarui.</div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Ubah Kartu Anggota</h2>
        <form method="post">
            <div class="field">
                <label>Anggota</label>
                <select name="member_id" required>
                    <option value="">— Pilih Anggota —</option>
                    <?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['name']) ?> (<?= e($m['rfid1'] ?? '-') ?><?= $m['rfid2']?' / '.$m['rfid2']:'' ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Kolom RFID</label>
                <select name="field">
                    <option value="rfid1">RFID 1</option>
                    <option value="rfid2">RFID 2</option>
                </select>
            </div>
            <div class="field"><label>Nilai RFID Baru</label><input type="text" name="new_value" placeholder="UID kartu baru" required></div>
            <div class="field"><label>Alasan</label><input type="text" name="reason" placeholder="Kartu rusak / hilang / mutasi"></div>
            <button class="btn" type="submit" name="change_card">Simpan Perubahan</button>
        </form>
        <p class="muted" style="margin-top:12px;">Riwayat perubahan bersifat <b>immutable</b> dan tidak mengubah data kehadiran yang sudah tercatat.</p>
    </div>

    <div class="card">
        <h2>Riwayat Perubahan</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Waktu</th><th>Anggota</th><th>Kolom</th><th>Dari → Ke</th><th>Alasan</th></tr></thead>
                <tbody>
                <?php if (empty($history)): ?><tr><td colspan="5" class="empty">Belum ada perubahan kartu.</td></tr><?php else: foreach ($history as $h): ?>
                    <tr>
                        <td class="muted"><?= e(tgl_id($h['created_at'], true)) ?></td>
                        <td><?= e($h['member_name']) ?></td>
                        <td><span class="badge blue"><?= e($h['field']) ?></span></td>
                        <td><?= e($h['old_value'] ?? '-') ?> → <b><?= e($h['new_value'] ?? '-') ?></b></td>
                        <td class="muted"><?= e($h['reason'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
