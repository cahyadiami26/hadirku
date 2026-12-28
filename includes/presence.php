<?php
/**
 * HadirQu — Helper Pencatatan Presensi (dipakai Web PWA, API Android, dan Terminal ESP32)
 */

/**
 * Jadwal berlaku hari ini untuk anggota (individu dahulu, lalu divisi).
 */
function todays_schedule(int $gid, array $member): ?array
{
    return db_row("SELECT s.* FROM schedule_assignments sa JOIN schedules s ON s.id = sa.schedule_id
                   WHERE sa.group_id = ? AND (sa.member_id = ? OR sa.divisi = ?)
                     AND sa.valid_from <= CURDATE() AND (sa.valid_to IS NULL OR sa.valid_to >= CURDATE())
                   ORDER BY sa.member_id DESC LIMIT 1",
        'iis', [$gid, (int) $member['id'], $member['divisi'] ?? '']);
}

/**
 * Arah presensi berikutnya hari ini: 'in' | 'out' | null (sudah lengkap).
 */
function next_attendance_direction(int $gid, int $mid): ?string
{
    $rows = db_all("SELECT direction FROM attendance WHERE member_id = ? AND DATE(server_time) = CURDATE()", 'i', [$mid]);
    $hasIn  = (bool) array_filter($rows, fn($r) => $r['direction'] === 'in');
    $hasOut = (bool) array_filter($rows, fn($r) => $r['direction'] === 'out');
    if (!$hasIn)      return 'in';
    elseif (!$hasOut) return 'out';
    return null;
}

/**
 * Simpan file selfie (dataURL base64) dengan kompresi sesuai seting group.
 * Mengembalikan nama file atau null.
 */
function save_selfie(string $dataUrl, int $gid): ?string
{
    if (!preg_match('#^data:image/(jpeg|jpg|png);base64,#', $dataUrl)) return null;
    $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($bin === false) return null;

    $tmp = tempnam(sys_get_temp_dir(), 'slf');
    file_put_contents($tmp, $bin);
    if (!is_dir(UPLOADS_PATH . '/selfies')) mkdir(UPLOADS_PATH . '/selfies', 0755, true);
    $photo = 'selfie_' . random_token(8) . '.jpg';
    $gs = db_row("SELECT selfie_quality FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    $quality = (int) ($gs['selfie_quality'] ?? 70);
    $ok = compress_image($tmp, UPLOADS_PATH . '/selfies/' . $photo, $quality, 1024);
    @unlink($tmp);
    return $ok ? $photo : null;
}

/**
 * Rekam presensi via PONSEL (GPS + selfie).
 * @return array ['ok'=>true,'direction','status','photo','distance'] atau ['ok'=>false,'code','message']
 */
function record_phone_presence(int $gid, int $mid, ?float $lat, ?float $lng, ?string $selfieDataUrl): array
{
    $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    $mode = $gs['presence_mode'] ?? 'both';
    if ($mode === 'terminal') {
        return ['ok' => false, 'code' => 'mode_disabled', 'message' => 'Presensi ponsel dimatikan admin.'];
    }

    $nextDir = next_attendance_direction($gid, $mid);
    if ($nextDir === null) {
        return ['ok' => false, 'code' => 'complete', 'message' => 'Presensi hari ini sudah lengkap.'];
    }

    // Geofence (bila diatur)
    $distance = null;
    if ($gs['geofence_lat'] && $gs['geofence_lng']) {
        if ($lat === null || $lng === null) {
            return ['ok' => false, 'code' => 'gps_missing', 'message' => 'Lokasi GPS belum didapat.'];
        }
        $distance = haversine((float) $gs['geofence_lat'], (float) $gs['geofence_lng'], $lat, $lng);
        if ($distance > (int) $gs['geofence_radius']) {
            return ['ok' => false, 'code' => 'geofence_out',
                    'message' => "Anda di luar radius kantor (±{$distance} m).", 'distance' => $distance];
        }
    }

    // Selfie wajib
    if (!$selfieDataUrl) {
        return ['ok' => false, 'code' => 'selfie_required', 'message' => 'Foto selfie wajib diambil.'];
    }
    $photo = save_selfie($selfieDataUrl, $gid);
    if ($photo === null) {
        return ['ok' => false, 'code' => 'photo_invalid', 'message' => 'Foto selfie tidak valid / gagal diproses.'];
    }

    // Status terlambat (hanya untuk masuk, berdasarkan jadwal + toleransi)
    $status = 'hadir';
    $member = db_row("SELECT * FROM members WHERE id = ?", 'i', [$mid]);
    $schedule = $member ? todays_schedule($gid, $member) : null;
    if ($nextDir === 'in' && $schedule) {
        $tol = (int) ($gs['tolerance_minutes'] ?? 0);
        $batas = strtotime(today() . ' ' . $schedule['start_time']) + $tol * 60;
        if (time() > $batas) $status = 'terlambat';
    }

    db_insert("INSERT INTO attendance (group_id, member_id, type, direction, latitude, longitude, photo, server_time, status)
               VALUES (?,?,?,?,?,?,?,?,NOW())",
        'iissddss', [$gid, $mid, 'phone', $nextDir, $lat, $lng, $photo, $status]);

    log_activity('member', $mid, 'create', 'attendance', null, null, ['direction' => $nextDir, 'via' => 'phone'], $gid);
    notify_attendance([
        'group_id' => $gid, 'member_id' => $mid, 'direction' => $nextDir,
        'type' => 'phone', 'server_time' => date('Y-m-d H:i:s'), 'status' => $status,
    ]);

    return ['ok' => true, 'direction' => $nextDir, 'status' => $status, 'photo' => $photo, 'distance' => $distance];
}

/**
 * Rekam presensi dari TERMINAL ESP32 (tap RFID).
 * @return array ['ok'=>true,'member','direction','status'] atau ['ok'=>false,'code','message']
 */
function record_terminal_presence(int $terminalId, string $rfid): array
{
    $t = db_row("SELECT * FROM terminals WHERE id = ?", 'i', [$terminalId]);
    if (!$t || $t['status'] !== 'active') {
        return ['ok' => false, 'code' => 'terminal_inactive', 'message' => 'Terminal tidak aktif.'];
    }
    $gid = (int) $t['group_id'];

    $m = db_row("SELECT * FROM members WHERE group_id = ? AND (rfid1 = ? OR rfid2 = ?)", 'iss', [$gid, $rfid, $rfid]);
    if (!$m) {
        return ['ok' => false, 'code' => 'unknown_card', 'message' => 'Kartu tidak terdaftar.'];
    }

    $nextDir = next_attendance_direction($gid, (int) $m['id']);
    if ($nextDir === null) {
        return ['ok' => false, 'code' => 'complete',
                'message' => 'Presensi hari ini sudah lengkap.', 'member' => $m['name']];
    }

    $gs = db_row("SELECT * FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    $status = 'hadir';
    if ($nextDir === 'in') {
        $schedule = todays_schedule($gid, $m);
        if ($schedule) {
            $tol = (int) ($gs['tolerance_minutes'] ?? 0);
            $batas = strtotime(today() . ' ' . $schedule['start_time']) + $tol * 60;
            if (time() > $batas) $status = 'terlambat';
        }
    }

    db_insert("INSERT INTO attendance (group_id, member_id, terminal_id, type, direction, rfid, server_time, status)
               VALUES (?,?,?,?,?,?,NOW(),?)",
        'iiiisss', [$gid, (int) $m['id'], $terminalId, 'terminal', $nextDir, $rfid, $status]);

    log_activity('member', (int) $m['id'], 'create', 'attendance', null, null,
        ['direction' => $nextDir, 'via' => 'terminal', 'terminal' => $t['name'], 'rfid' => $rfid], $gid);
    notify_attendance([
        'group_id' => $gid, 'member_id' => (int) $m['id'], 'direction' => $nextDir,
        'type' => 'terminal', 'server_time' => date('Y-m-d H:i:s'), 'status' => $status,
    ]);

    return ['ok' => true, 'member' => $m['name'], 'direction' => $nextDir, 'status' => $status];
}
