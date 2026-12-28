<?php
/**
 * HadirQu — Superadmin: Seting Sistem
 * - Kompresi image selfie (kualitas) — diterapkan ke semua group.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('superadmin');

$quality = (int) get_global('selfie_quality', 70);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $quality = (int) ($_POST['selfie_quality'] ?? 70);
    if ($quality < 10) $quality = 10;
    if ($quality > 100) $quality = 100;

    set_global('selfie_quality', $quality);
    // Terapkan ke semua group agar langsung efektif
    db_query("UPDATE group_settings SET selfie_quality = ?", 'i', [$quality]);

    log_activity('superadmin', $u['id'], 'update', 'global_settings', null, null, ['selfie_quality' => $quality]);
    $saved = true;
}

$pageTitle = 'Seting Sistem';
$active = 'settings';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($saved)): ?><div class="alert success">Seting kompresi selfie disimpan & diterapkan ke semua group.</div><?php endif; ?>

<div class="card" style="max-width:560px;">
    <h2>Kompresi Image Selfie</h2>
    <p class="muted">Selfie presensi ponsel dikompresi sebelum disimpan. Kualitas rendah = ukuran file kecil (hemat storage), kualitas tinggi = gambar lebih tajam.</p>
    <form method="post">
        <div class="field">
            <label>Kualitas Kompresi (0–100)</label>
            <input type="range" min="10" max="100" step="5" name="selfie_quality" value="<?= $quality ?>" oninput="document.getElementById('qv').textContent=this.value">
            <span class="hint">Nilai saat ini: <b id="qv"><?= $quality ?></b></span>
        </div>
        <button class="btn" type="submit" name="save">Simpan</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
