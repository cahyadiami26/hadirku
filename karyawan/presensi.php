<?php
/**
 * HadirQu — Karyawan: Catat Presensi via Ponsel (GPS + Selfie)
 * Mode presensi diatur admin group (terminal/phone/both).
 * Selfie dikompresi di sisi browser (canvas) sesuai seting kualitas group.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('member');
$mid = (int) $u['id'];
$gid = (int) $u['group_id'];

$g  = db_row("SELECT * FROM groups WHERE id = ?", 'i', [$gid]);
$gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
$mode = $gs['presence_mode'] ?? 'both';

$mem = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);

// Jadwal hari ini (individu dahulu, lalu divisi) + arah presensi berikutnya
$schedule = todays_schedule($gid, $mem);
$nextDir  = next_attendance_direction($gid, $mid);
$todayAtt = db_all("SELECT * FROM attendance WHERE member_id = ? AND DATE(server_time) = CURDATE()", 'i', [$mid]);
$hasIn  = (bool) array_filter($todayAtt, fn($r) => $r['direction'] === 'in');
$hasOut = (bool) array_filter($todayAtt, fn($r) => $r['direction'] === 'out');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = record_phone_presence(
        $gid,
        $mid,
        ($_POST['latitude'] ?? '') !== '' ? (float) $_POST['latitude'] : null,
        ($_POST['longitude'] ?? '') !== '' ? (float) $_POST['longitude'] : null,
        $_POST['selfie'] ?? null
    );
    if ($res['ok']) {
        set_flash('success', 'Presensi ' . ($res['direction'] === 'in' ? 'MASUK' : 'PULANG') . ' berhasil dicatat' .
            ($res['status'] === 'terlambat' ? ' (terlambat)' : '') . '.');
        redirect(BASE_URL . '/karyawan/attendance.php');
    }
    $error = $res['message'];
}

$pageTitle = 'Catat Presensi';
$active = 'presensi';
require_once __DIR__ . '/../includes/header.php';
$flash = get_flash();
if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Presensi Hari Ini</h2>
        <p class="muted" style="margin-top:0;"><?= e(date('l, d F Y')) ?></p>
        <table class="data">
            <tr><td>Jadwal</td><td><?= $schedule ? '<b>' . e($schedule['name']) . '</b> ' . e(substr($schedule['start_time'],0,5)) . '–' . e(substr($schedule['end_time'],0,5)) : '<span class="muted">Tidak ada jadwal</span>' ?></td></tr>
            <tr><td>Toleransi</td><td><?= (int) ($gs['tolerance_minutes'] ?? 0) ?> menit</td></tr>
            <tr><td>Presensi Masuk</td><td><?= $hasIn ? '<span class="badge green">Sudah</span>' : '<span class="badge gray">Belum</span>' ?></td></tr>
            <tr><td>Presensi Pulang</td><td><?= $hasOut ? '<span class="badge green">Sudah</span>' : '<span class="badge gray">Belum</span>' ?></td></tr>
        </table>

        <?php if ($mode === 'terminal'): ?>
            <div class="alert error">Metode presensi group: <b>Terminal RFID saja</b>.</div>
        <?php elseif ($nextDir === null): ?>
            <div class="alert success">Presensi hari ini sudah lengkap. Terima kasih!</div>
        <?php endif; ?>
    </div>

    <?php if ($mode !== 'terminal' && $nextDir !== null): ?>
    <div class="card">
        <h2><?= $nextDir === 'in' ? '🟢 Presensi Masuk' : '🔴 Presensi Pulang' ?></h2>
        <form method="post" id="presenceForm">
            <input type="hidden" name="latitude"  id="latitude"  value="">
            <input type="hidden" name="longitude" id="longitude" value="">
            <input type="hidden" name="selfie"    id="selfie"    value="">

            <div class="field">
                <label>Lokasi GPS</label>
                <div id="geoStatus" class="muted">Mengambil lokasi…</div>
            </div>

            <div class="field">
                <label>Selfie</label>
                <input type="file" accept="image/*" capture="user" id="selfieFile" class="camera-input">
                <video id="cam" autoplay playsinline muted style="display:none;width:100%;border-radius:12px;margin-top:8px;"></video>
                <canvas id="snapCanvas" style="display:none;"></canvas>
                <img id="preview" style="display:none;width:100%;border-radius:12px;margin-top:8px;">
            </div>

            <button class="btn big" type="submit" id="submitBtn" style="width:100%;">✓ Catat <?= $nextDir === 'in' ? 'Masuk' : 'Pulang' ?></button>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var geoStatus = document.getElementById('geoStatus');
    var latField = document.getElementById('latitude');
    var lngField = document.getElementById('longitude');
    var quality = <?= (int) ($gs['selfie_quality'] ?? 70) ?>;

    // GPS
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (pos) {
            latField.value = pos.coords.latitude.toFixed(8);
            lngField.value = pos.coords.longitude.toFixed(8);
            geoStatus.textContent = '📍 Lokasi didapat (±' + Math.round(pos.coords.accuracy) + ' m)';
        }, function () {
            geoStatus.textContent = '⚠️ Lokasi tidak tersedia — izinkan akses GPS.';
        }, { enableHighAccuracy: true, timeout: 10000 });
    } else {
        geoStatus.textContent = '⚠️ Browser tidak mendukung GPS.';
    }

    // Selfie: kamera depan langsung bila bisa, fallback ke input file
    var video = document.getElementById('cam');
    var canvas = document.getElementById('snapCanvas');
    var preview = document.getElementById('preview');
    var selfieField = document.getElementById('selfie');
    var fileInput = document.getElementById('selfieFile');
    var snapTaken = false;

    function compressToDataUrl(sourceCanvas) {
        return sourceCanvas.toDataURL('image/jpeg', quality / 100);
    }

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } }).then(function (stream) {
            video.srcObject = stream;
            video.style.display = 'block';
            // tombol jepret dinamis
            var btn = document.createElement('button');
            btn.type = 'button'; btn.className = 'btn'; btn.textContent = '📷 Jepret Selfie';
            btn.style.marginTop = '8px';
            btn.onclick = function () {
                var w = video.videoWidth, h = video.videoHeight;
                var scale = Math.min(1, 1024 / Math.max(w, h));
                canvas.width = w * scale; canvas.height = h * scale;
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                selfieField.value = compressToDataUrl(canvas);
                preview.src = selfieField.value;
                preview.style.display = 'block';
                snapTaken = true;
                if (stream.getTracks) stream.getTracks().forEach(function (t) { t.stop(); });
                video.style.display = 'none';
                btn.remove();
            };
            video.parentNode.insertBefore(btn, video.nextSibling);
        }).catch(function () { /* fallback ke input file */ });
    }

    // Fallback input file → kompres via canvas
    fileInput.addEventListener('change', function () {
        if (snapTaken || !this.files || !this.files[0]) return;
        var img = new Image();
        img.onload = function () {
            var scale = Math.min(1, 1024 / Math.max(img.width, img.height));
            canvas.width = img.width * scale; canvas.height = img.height * scale;
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            selfieField.value = compressToDataUrl(canvas);
            preview.src = selfieField.value;
            preview.style.display = 'block';
        };
        img.src = URL.createObjectURL(this.files[0]);
    });

    // Validasi sebelum submit
    document.getElementById('presenceForm').addEventListener('submit', function (e) {
        var ok = true, msg = [];
        if (!selfieField.value) { ok = false; msg.push('ambil foto selfie'); }
        if (!latField.value)    { ok = false; msg.push('tunggu lokasi GPS terbaca'); }
        if (!ok) { e.preventDefault(); alert('Mohon ' + msg.join(' dan ') + ' dulu.'); }
    });
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
