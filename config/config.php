<?php
/**
 * HadirQu — Konfigurasi Global
 * ------------------------------------------------------------
 * Semua path & konstanta global didefinisikan di sini.
 * File ini di-include pertama kali oleh bootstrap.
 */

// --- Keamanan: cegah akses langsung ---
if (!defined('HADIRQU_LOADED')) {
    // define flag akan diset oleh bootstrap utama; jika diakses langsung, hentikan.
    if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
        http_response_code(403);
        exit('Direct access denied.');
    }
}

// --- Informasi Aplikasi ---
define('APP_NAME', 'HadirQu');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Sistem Presensi Multi-Group');

// --- Path (absolut di server) ---
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('LIB_PATH', ROOT_PATH . '/lib');

// --- URL (ubah sesuai domain deploy Anda) ---
// PRODUKSI: https://hadirqu.paduapps.web.id
// APP_URL di-set eksplisit agar BASE_URL selalu benar walau di balik proxy/CDN.
// Kosongkan ('') untuk deteksi otomatis — berguna saat development lokal.
define('APP_URL', 'https://hadirqu.paduapps.web.id');

// Deteksi HTTPS mendukung: native HTTPS, reverse proxy (X-Forwarded-Proto), dan port 443.
$__fwdProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
$__isHttps  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || strtolower($__fwdProto) === 'https'
           || ($_SERVER['SERVER_PORT'] ?? null) == 443;
define('IS_HTTPS', $__isHttps);

if (APP_URL !== '') {
    define('BASE_URL', rtrim(APP_URL, '/'));
} else {
    $__proto = IS_HTTPS ? 'https://' : 'http://';
    $__host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $__base  = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    // Jika script berada di subfolder peran (admin/, karyawan/), naik ke root app.
    while ($__base !== '' && !is_dir(ROOT_PATH . $__base . '/config') && $__base !== '/') {
        $__base = dirname($__base);
        if ($__base === '.') { $__base = ''; break; }
    }
    define('BASE_URL', $__proto . $__host . ($__base === '/' ? '' : $__base));
}

define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// --- Upload limits ---
define('MAX_LOGO_SIZE', 2 * 1024 * 1024);   // 2 MB
define('MAX_SELFIE_SIZE', 3 * 1024 * 1024);  // 3 MB
define('ALLOWED_IMG', ['image/jpeg', 'image/png', 'image/webp']);

// Logo brand aplikasi (file di uploads/logos/) — dipakai di sidebar & halaman login.
// Bila file tidak ada, otomatis fallback ke teks "HQ".
define('BRAND_LOGO_FILE', 'logo_hadirqu.png');

// --- Session ---
define('SESSION_NAME', 'HADIRQU_SESS');
define('SESSION_LIFETIME', 60 * 60 * 8); // 8 jam

// --- API ---
define('API_TOKEN_TTL', 60 * 60 * 24 * 7); // 7 hari

// --- Timezone default (server mencatat UTC; tampilan disesuaikan per group bila perlu) ---
date_default_timezone_set('Asia/Jakarta');

// --- Flag bahwa config sudah load ---
define('HADIRQU_CONFIG_LOADED', true);
