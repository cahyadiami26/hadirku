<?php
/**
 * HadirQu — Admin Group: Seting Data Group, Toleransi, Mode Presensi & Geofence
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$g  = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$gid]);
$gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
if (!$gs) { // jaga-jaga
    db_query("INSERT IGNORE INTO group_settings (group_id) VALUES (?)", 'i', [$gid]);
    $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    // Simpan data group + toleransi + mode presensi (TIDAK menyentuh kolom geofence)
    $name    = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $tol     = (int) ($_POST['tolerance_minutes'] ?? 15);
    $mode    = in_array($_POST['presence_mode'] ?? '', ['terminal','phone','both']) ? $_POST['presence_mode'] : 'both';

    if ($name === '') { $error = 'Nama group wajib diisi.'; }
    else {
        $logo = $g['logo'];
        if (!empty($_FILES['logo']['name'])) {
            $up = upload_image($_FILES['logo'], UPLOADS_PATH . '/logos', MAX_LOGO_SIZE, ALLOWED_IMG, 'logo');
            if ($up === false) $error = 'Gagal upload logo.';
            else {
                if ($g['logo'] && file_exists(UPLOADS_PATH . '/logos/' . $g['logo'])) @unlink(UPLOADS_PATH . '/logos/' . $g['logo']);
                $logo = $up;
            }
        }
        if (!isset($error)) {
            $oldG = $g; $oldS = $gs;
            db_query("UPDATE groups SET name=?, address=?, phone=?, logo=? WHERE id=?",
                'ssssi', [$name, $address, $phone, $logo, $gid]);
            db_query("UPDATE group_settings SET tolerance_minutes=?, presence_mode=? WHERE group_id=?",
                'isi', [$tol, $mode, $gid]);
            log_activity('admin', $u['id'], 'update', 'groups', $gid, $oldG, ['name'=>$name,'address'=>$address,'phone'=>$phone], $gid);
            log_activity('admin', $u['id'], 'update', 'group_settings', $gid, $oldS, ['tolerance_minutes'=>$tol,'presence_mode'=>$mode], $gid);
            $saved = true;
            $g  = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$gid]);
            $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_geofence'])) {
    // Simpan geofence saja (form terpisah)
    $latStr = trim($_POST['geofence_lat'] ?? '');
    $lngStr = trim($_POST['geofence_lng'] ?? '');
    $grad   = max(1, (int) ($_POST['geofence_radius'] ?? 100));

    if (($latStr === '') !== ($lngStr === '')) {
        $error = 'Latitude dan longitude harus diisi keduanya — atau dikosongkan keduanya untuk menonaktifkan geofence.';
    } else {
        $glat = $latStr === '' ? null : (float) $latStr;
        $glng = $lngStr === '' ? null : (float) $lngStr;
        $oldS = $gs;
        db_query("UPDATE group_settings SET geofence_lat=?, geofence_lng=?, geofence_radius=? WHERE group_id=?",
            'ddii', [$glat, $glng, $grad, $gid]);
        log_activity('admin', $u['id'], 'update', 'group_settings', $gid, $oldS,
            ['geofence_lat'=>$glat,'geofence_lng'=>$glng,'geofence_radius'=>$grad], $gid);
        $savedGeo = true;
        $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    }
}

$pageTitle = 'Seting Group';
$active = 'settings';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($saved)): ?><div class="alert success">Seting group & mode presensi disimpan.</div><?php endif; ?>
<?php if (isset($savedGeo)): ?><div class="alert success">Seting geofence disimpan.</div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Data Group (Kop Laporan)</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="field"><label>Nama Institusi *</label><input type="text" name="name" value="<?= e($g['name']) ?>" required></div>
            <div class="field"><label>Alamat</label><textarea name="address"><?= e($g['address'] ?? '') ?></textarea></div>
            <div class="field"><label>Nomor Telepon</label><input type="text" name="phone" value="<?= e($g['phone'] ?? '') ?>"></div>
            <div class="field">
                <label>Logo</label>
                <?php if (!empty($g['logo'])): ?><p><img src="<?= e(UPLOADS_URL . '/logos/' . $g['logo']) ?>" style="max-height:56px;border-radius:8px;"></p><?php endif; ?>
                <input type="file" name="logo" accept="image/*"><span class="hint">JPG/PNG/WebP, maks 2 MB.</span>
            </div>
            <hr style="border:0;border-top:1px solid var(--slate-100);margin:14px 0;">
            <h3>Waktu & Mode Presensi</h3>
            <div class="field">
                <label>Toleransi Keterlambatan (menit)</label>
                <input type="number" name="tolerance_minutes" min="0" value="<?= e($gs['tolerance_minutes'] ?? 15) ?>">
                <span class="hint">Lewati batas ini → presensi ditandai <b>Terlambat</b>.</span>
            </div>
            <div class="field">
                <label>Metode Presensi</label>
                <select name="presence_mode">
                    <option value="terminal" <?= ($gs['presence_mode']??'')==='terminal'?'selected':'' ?>>Terminal RFID saja</option>
                    <option value="phone"    <?= ($gs['presence_mode']??'')==='phone'?'selected':'' ?>>Ponsel (GPS + Selfie) saja</option>
                    <option value="both"     <?= ($gs['presence_mode']??'both')==='both'?'selected':'' ?>>Keduanya</option>
                </select>
            </div>
            <button class="btn" type="submit" name="save">Simpan Seting</button>
        </form>
    </div>

    <div class="card">
        <h2>Geofence GPS (Presensi Ponsel)</h2>
        <p class="muted">Titik pusat & radius. Presensi ponsel di luar radius ditolak (kecuali mode terminal).</p>
        <form method="post">
            <div class="grid grid-2">
                <div class="field"><label>Latitude</label><input type="text" name="geofence_lat" value="<?= e($gs['geofence_lat'] ?? '') ?>" placeholder="-6.200000"></div>
                <div class="field"><label>Longitude</label><input type="text" name="geofence_lng" value="<?= e($gs['geofence_lng'] ?? '') ?>" placeholder="106.800000"></div>
            </div>
            <div class="field"><label>Radius (meter)</label><input type="number" name="geofence_radius" min="1" value="<?= e($gs['geofence_radius'] ?? 100) ?>"></div>
            <p class="muted">Tip: buka Google Maps di lokasi kantor, klik kanan → salin koordinat.</p>
            <button class="btn" type="submit" name="save_geofence">Simpan Geofence</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
