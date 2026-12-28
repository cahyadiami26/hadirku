<?php
/**
 * HadirQu — Karyawan: Approval Pengajuan Bawahan
 * (anggota yang atasan_id-nya = user saat ini)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$mid = (int) $u['id'];
$gid = (int) $u['group_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id   = (int) ($_POST['id'] ?? 0);
    $act  = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
    $note = trim($_POST['response_note'] ?? '');

    // pastikan pengaju adalah bawahan
    $lr = db_row("SELECT lr.* FROM leave_requests lr
                  JOIN members m ON m.id = lr.member_id
                  WHERE lr.id = ? AND lr.group_id = ? AND m.atasan_id = ? AND lr.status = 'pending'",
        'iii', [$id, $gid, $mid]);
    if ($lr) {
        db_query("UPDATE leave_requests SET status=?, approved_by=?, response_note=?, responded_at=NOW() WHERE id=?",
            'sisi', [$act, $mid, $note, $id]);
        log_activity('member', $mid, 'update', 'leave_requests', $id, ['status'=>'pending'], ['status'=>$act], $gid);
        notify_leave_result(array_merge($lr, ['status' => $act]));
        set_flash('success', 'Pengajuan telah Anda ' . ($act === 'approved' ? 'setujui' : 'tolak') . '.');
    }
    redirect(BASE_URL . '/karyawan/approvals.php');
}

$pending  = db_all("SELECT lr.*, m.name FROM leave_requests lr JOIN members m ON m.id = lr.member_id
                    WHERE lr.group_id = ? AND m.atasan_id = ? AND lr.status = 'pending'
                    ORDER BY lr.created_at ASC", 'ii', [$gid, $mid]);
$history  = db_all("SELECT lr.*, m.name FROM leave_requests lr JOIN members m ON m.id = lr.member_id
                    WHERE lr.group_id = ? AND m.atasan_id = ? AND lr.status <> 'pending'
                    ORDER BY lr.responded_at DESC LIMIT 50", 'ii', [$gid, $mid]);

$pageTitle = 'Approval Bawahan';
$active = 'approvals';
require_once __DIR__ . '/../includes/header.php';
$flash = get_flash();
if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Menunggu Persetujuan <?= $pending ? '<span class="badge amber">' . count($pending) . '</span>' : '' ?></h2>
        <?php if (empty($pending)): ?>
            <div class="empty">Tidak ada pengajuan menunggu. 👍</div>
        <?php else: foreach ($pending as $l): ?>
            <div class="approval-item">
                <div>
                    <b><?= e($l['name']) ?></b>
                    <span class="badge blue"><?= e(ucfirst(str_replace('_',' ',$l['type']))) ?></span>
                    <div class="muted" style="margin-top:4px;">
                        <?= e(tgl_id($l['start_date'])) ?><?= $l['end_date']!==$l['start_date']?' – '.e(tgl_id($l['end_date'])):'' ?>
                    </div>
                    <div class="muted">“<?= e($l['reason'] ?? '-') ?>”</div>
                </div>
                <form method="post" class="approval-actions">
                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                    <input type="text" name="response_note" placeholder="Catatan (opsional)">
                    <button class="btn" type="submit" name="action" value="approve">✓ Setujui</button>
                    <button class="btn danger" type="submit" name="action" value="reject">✕ Tolak</button>
                </form>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="card">
        <h2>Riwayat Keputusan</h2>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Anggota</th><th>Jenis</th><th>Tanggal</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody>
                <?php if (empty($history)): ?><tr><td colspan="5" class="empty">Belum ada keputusan.</td></tr>
                <?php else: foreach ($history as $l): ?>
                    <tr>
                        <td><b><?= e($l['name']) ?></b></td>
                        <td><?= e(ucfirst(str_replace('_',' ',$l['type']))) ?></td>
                        <td class="muted"><?= e(tgl_id($l['start_date'])) ?><?= $l['end_date']!==$l['start_date']?' – '.e(tgl_id($l['end_date'])):'' ?></td>
                        <td><span class="badge <?= $l['status']==='approved'?'green':'red' ?>"><?= $l['status']==='approved'?'Disetujui':'Ditolak' ?></span></td>
                        <td class="muted"><?= e($l['response_note'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
