<?php
/**
 * HadirQu — Helper Functions Umum
 */
require_once __DIR__ . '/../config/database.php';

/**
 * Redirect ke url relatif terhadap BASE_URL.
 */
function redirect(string $path): void
{
    if (headers_sent()) {
        echo '<meta http-equiv="refresh" content="0;url=' . e($path) . '">';
        exit;
    }
    header('Location: ' . $path);
    exit;
}

/**
 * Ambil IP address pengunjung (aman untuk proxy).
 */
function get_client_ip(): string
{
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = explode(',', $_SERVER[$k])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

/**
 * Format tanggal Indonesia.
 */
function tgl_id(string $datetime, bool $withTime = false): string
{
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $ts = strtotime($datetime);
    $b = $bulan[(int) date('n', $ts)];
    $out = date('d', $ts) . ' ' . $b . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' ' . date('H:i', $ts);
    }
    return $out;
}

/**
 * Nama bulan penuh (Indonesia), 1–12.
 */
function nama_bulan_id(int $month): string
{
    static $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                     'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $bulan[$month] ?? '';
}

/**
 * Hitung selisih menit antara dua waktu (absolut).
 */
function diff_minutes(string $a, string $b): int
{
    return (int) abs((strtotime($a) - strtotime($b)) / 60);
}

/**
 * Tanggal hari ini (Y-m-d) dalam timezone aplikasi.
 */
function today(): string
{
    return date('Y-m-d');
}

/**
 * Generate token acak (hex).
 */
function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Validasi apakah string adalah hex HWID 4 digit (contoh: 'A1B2').
 */
function valid_hwid(string $hwid): bool
{
    return (bool) preg_match('/^[0-9A-Fa-f]{4}$/', $hwid);
}

/**
 * Flash message (disimpan sekali di session, tampil sekali).
 */
function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Upload file gambar (validasi tipe & ukuran), kembalikan nama file atau false.
 */
function upload_image(array $file, string $destDir, int $maxSize, array $allowed, string $prefix = ''): string|false
{
    if (!isset($file['error']) || is_array($file['error'])) return false;
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if (!in_array($file['type'], $allowed, true)) return false;
    if ($file['size'] > $maxSize) return false;

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $ext = $map[$file['type']] ?? $ext;

    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $name = ($prefix ? $prefix . '_' : '') . random_token(8) . '.' . $ext;
    $target = rtrim($destDir, '/') . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) return false;
    return $name;
}

/**
 * Kompresi & resize gambar (selfie) sebelum disimpan.
 * Menggunakan GD. $quality 0-100.
 * Mengembalikan true jika berhasil.
 */
function compress_image(string $srcPath, string $destPath, int $quality = 70, int $maxDim = 1024): bool
{
    if (!extension_loaded('gd')) return copy($srcPath, $destPath);
    [$w, $h, $type] = getimagesize($srcPath);
    if (!$w) return false;

    $src = match ($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($srcPath),
        IMAGETYPE_PNG  => imagecreatefrompng($srcPath),
        IMAGETYPE_WEBP => (function_exists('imagecreatefromwebp') ? imagecreatefromwebp($srcPath) : null),
        default => null
    };
    if (!$src) return false;

    // Hitung dimensi baru (resize proporsional)
    $scale = min(1, $maxDim / max($w, $h));
    $nw = (int) ($w * $scale);
    $nh = (int) ($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    if ($type === IMAGETYPE_PNG) {
        imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $ok = match ($type) {
        IMAGETYPE_PNG  => imagepng($dst, $destPath, 9),
        IMAGETYPE_WEBP => (function_exists('imagewebp') ? imagewebp($dst, $destPath, $quality) : imagejpeg($dst, $destPath, $quality)),
        default        => imagejpeg($dst, $destPath, $quality)
    };
    imagedestroy($src);
    imagedestroy($dst);
    return (bool) $ok;
}

/**
 * Hitung jarak (meter) antara dua koordinat (Haversine).
 */
function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $R = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return (int) (2 * $R * asin(sqrt($a)));
}

/**
 * Kirim notifikasi WhatsApp via Fonnte.
 * $token = token API Fonnte, $target = nomor tujuan (628xxx),
 * $message = isi pesan. Mengembalikan true/false.
 */
function send_whatsapp(string $token, string $target, string $message): bool
{
    if (!$token || !$target) return false;
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'target' => $target,
            'message' => $message,
        ],
        CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
        CURLOPT_TIMEOUT => 15,
    ]);
    $resp = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    if ($err) error_log('Fonnte error: ' . $err);
    return $resp !== false && !$err;
}

/**
 * Ambil global setting (level superadmin).
 */
function get_global(string $key, $default = null)
{
    $r = db_row("SELECT value FROM global_settings WHERE `key` = ?", 's', [$key]);
    return $r ? $r['value'] : $default;
}

/**
 * Set / update global setting.
 */
function set_global(string $key, $value): void
{
    db_query(
        "INSERT INTO global_settings (`key`, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value)",
        'ss', [$key, (string) $value]
    );
}

/**
 * Output JSON (untuk API).
 */
function json_out($data, int $httpCode = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($httpCode);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
