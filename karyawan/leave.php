<?php
/**
 * HadirQu — Karyawan: Pengajuan Ijin / Sakit / Cuti / Perubahan Jadwal
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$mid = (int) $u['id'];
$gid = (int) $u['group_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_leave'])) {
    $type = in_array($_POST['type'] ?? '', ['ijin','sakit','cuti','perubahan_jadwal']) ? $_POST['type'] : '';
    $from = $_POST['start_date'] ?? '';
    $to   = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($type === '')            $error = 'Pilih jenis pengajuan.';
    elseif (!$from)              $error = 'Tanggal mulai wajib diisi.';
    elseif (!$to)                $to = $from;
    elseif (strtotime($to) < strtotime($from)) $error = 'Tanggal selesai < tanggal mulai.';
    elseif ($reason === '')      $error = 'Alasan wajib diisi.';
    else {
        $id = db_insert("INSERT INTO leave_requests (group_id, member_id, type, start_date, end_date, reason, status)
                         VALUES (?,?,?,?,?,?, 'pending')", 'iissss', [$gid, $mid, $type, $from, $to, $reason]);
        log_activity('member', $mid, 'create', 'leave_requests', $id, null, ['type'=>$type], $gid);
        notify_leave_request(['group_id'=>$gid, 'member_id'=>$mid, 'type'=>$type, 'start_date'=>$from, 'end_date'=>$to, 'reason'=>$reason]);
        set_flash('success', 'Pengajuan terkirim, menunggu persetujuan atasan.');
        redirect(BASE_URL . '/karyawan/leave.php');
    }
}

$mine = db_all("SELECT lr.*, a.name AS approver_name FROM leave_requests lr
                LEFT JOIN members a ON a.id = lr.approved_by
                WHERE lr.member_id = ? ORDER BY lr.created_at DESC LIMIT 50", 'i', [$mid]);

$pageTitle = 'Pengajuan Saya';
$active = 'leave';
require_once __DIR__ . '/../includes/header.php';
$flash = get_flash();
if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Ajukan Baru</h2>
        <form method="post">
            <div class="field">
                <label>Jenis Pengajuan</label>
                <select name="type" required>
                    <option value="ijin">Ijin</option>
                    <option value="sakit">Sakit</option>
                    <option value="cuti">Cuti</option>
                    <option value="perubahan_jadwal">Perubahan Jadwal</option>
                </select>
            </div>
            <div class="grid grid-2">
                <div class="field"><label>Mulai</label><input type="date" name="start_date" value="<?= e(today()) ?>" required></div>
                <div class="field"><label>Sampai</label><input type="date" name="end_date" value="<?= e(today()) ?>"></div>
            </div>
            <div class="field"><label>Alasan</label><textarea name="reason" placeholder="Jelaskan alasan pengajuan…" required></textarea></div>
            <button class="btn" type="submit" name="submit_leave">Kirim Pengajuan</button>
        </form>
        <p class="muted" style="margin-top:10px;">Pengajuan memerlukan persetujuan atasan langsung.</p>
    </div>

    <div class="card">
        <h2>Riwayat Pengajuan</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Jenis</th><th>Tanggal</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody>
                <?php if (empty($mine)): ?><tr><td colspan="4" class="empty">Belum ada pengajuan.</td></tr>
                <?php else: foreach ($mine as $l): ?>
                    <tr>
                        <td><span class="badge <?= $l['status']==='approved'?'green':($l['status']==='rejected'?'red':'amber') ?>"><?= e(ucfirst(str_replace('_',' ',$l['type']))) ?></span></td>
                        <td class="muted"><?= e(tgl_id($l['start_date'])) ?><?= $l['end_date']!==$l['start_date']?' – '.e(tgl_id($l['end_date'])):'' ?></td>
                        <td>
                            <?= $l['status']==='pending' ? '⏳ Menunggu' : ($l['status']==='approved' ? '✅ Disetujui' : '❌ Ditolak') ?>
                            <?php if ($l['approver_name']): ?><br><span class="muted">oleh <?= e($l['approver_name']) ?></span><?php endif; ?>
                        </td>
                        <td class="muted"><?= e($l['response_note'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
