<?php
/**
 * HadirQu — Helper Notifikasi WhatsApp (Fonnte)
 * Dipanggil saat event presensi & pengajuan/approval ijin.
 */
require_once __DIR__ . '/functions.php';

/**
 * Kirim notifikasi ke nomor admin group (dari group_settings).
 */
function notify_group(int $gid, string $message): void
{
    $gs = db_row("SELECT fonnte_token, fonnte_number FROM group_settings WHERE group_id = ?", 'i', [$gid]);
    if (!$gs || !$gs['fonnte_token'] || !$gs['fonnte_number']) return;
    send_whatsapp($gs['fonnte_token'], $gs['fonnte_number'], $message);
}

/**
 * Notifikasi presensi (tap RFID / presensi ponsel).
 */
function notify_attendance(array $a): void
{
    $m = db_row("SELECT name FROM members WHERE id = ?", 'i', [$a['member_id']]);
    if (!$m) return;
    $dir = $a['direction'] === 'in' ? 'MASUK' : 'PULANG';
    $via = $a['type'] === 'terminal' ? 'Terminal' : 'Ponsel';
    $time = date('H:i', strtotime($a['server_time']));
    $msg = "📍 *Presensi {$dir}*\nNama: {$m['name']}\nWaktu: {$time}\nVia: {$via}";
    if ($a['status'] === 'terlambat') $msg .= "\n⚠️ Terlambat";
    notify_group((int) $a['group_id'], $msg);
}

/**
 * Notifikasi pengajuan ijin baru (ke atasan & admin).
 */
function notify_leave_request(array $lr): void
{
    $m = db_row("SELECT name, atasan_id FROM members WHERE id = ?", 'i', [$lr['member_id']]);
    if (!$m) return;
    $msg = "📝 *Pengajuan " . strtoupper($lr['type']) . "*\nDari: {$m['name']}\n" .
           "Tgl: " . tgl_id($lr['start_date']) . " – " . tgl_id($lr['end_date']) . "\n" .
           "Alasan: " . ($lr['reason'] ?? '-');
    notify_group((int) $lr['group_id'], $msg);
    // juga ke atasan langsung bila ada nomor WA? (atasan pakai telepon biasa; cukup ke admin group)
}

/**
 * Notifikasi hasil approval ijin (ke pemohon bila punya WA).
 */
function notify_leave_result(array $lr): void
{
    $m = db_row("SELECT name, phone FROM members WHERE id = ?", 'i', [$lr['member_id']]);
    if (!$m || !$m['phone']) return;
    $status = $lr['status'] === 'approved' ? 'DISETUJUI ✅' : 'DITOLAK ❌';
    $gs = db_row("SELECT fonnte_token FROM group_settings WHERE group_id = ?", 'i', [$lr['group_id']]);
    if (!$gs || !$gs['fonnte_token']) return;
    $target = preg_replace('/[^0-9]/', '', $m['phone']);
    if (strpos($target, '0') === 0) $target = '62' . substr($target, 1);
    $msg = "Halo {$m['name']}, pengajuan " . strtoupper($lr['type']) . " Anda *{$status}*.";
    send_whatsapp($gs['fonnte_token'], $target, $msg);
}
