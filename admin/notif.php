<?php
/**
 * HadirQu — Admin Group: Seting Notifikasi WhatsApp (Fonnte)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        $token  = trim($_POST['fonnte_token'] ?? '');
        $number = trim($_POST['fonnte_number'] ?? '');
        db_query("UPDATE group_settings SET fonnte_token=?, fonnte_number=? WHERE group_id=?", 'ssi', [$token, $number, $gid]);
        log_activity('admin', $u['id'], 'update', 'group_settings', $gid, null, ['fonnte'=>'set'], $gid);
        $saved = true;
        $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    } elseif (isset($_POST['test'])) {
        $token  = $gs['fonnte_token'] ?? '';
        $number = $gs['fonnte_number'] ?? '';
        $msg    = 'Halo! Ini pesan uji dari HadirQu (' . date('H:i') . ').';
        $ok = send_whatsapp($token, $number, $msg);
        $testResult = $ok ? 'Terkirim ke ' . $number : 'Gagal mengirim. Periksa token/nomor Fonnte.';
    }
}

$pageTitle = 'Notifikasi WA';
$active = 'settings';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($saved)): ?><div class="alert success">Seting WhatsApp disimpan.</div><?php endif; ?>
<?php if (isset($testResult)): ?><div class="alert <?= strpos($testResult,'Terkirim')!==false?'success':'error' ?>"><?= e($testResult) ?></div><?php endif; ?>

<div class="card" style="max-width:620px;">
    <h2>WhatsApp via Fonnte</h2>
    <p class="muted">Notifikasi kehadiran/ijin dapat dikirim via Fonnte. Dapatkan token di <a href="https://fonnte.com" target="_blank">fonnte.com</a>.</p>
    <form method="post">
        <div class="field">
            <label>Token API Fonnte</label>
            <input type="text" name="fonnte_token" value="<?= e($gs['fonnte_token'] ?? '') ?>" placeholder="xxxxxxx">
        </div>
        <div class="field">
            <label>Nomor Admin / Tujuan (628xxx)</label>
            <input type="text" name="fonnte_number" value="<?= e($gs['fonnte_number'] ?? '') ?>" placeholder="62812xxxxxx">
            <span class="hint">Nomor yang menerima notifikasi presensi/ijin.</span>
        </div>
        <div class="row">
            <button class="btn" type="submit" name="save">Simpan</button>
            <button class="btn secondary" type="submit" name="test">Kirim Pesan Uji</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
