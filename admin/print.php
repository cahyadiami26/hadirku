<?php
/**
 * HadirQu — Admin Group: Cetak Rekap Kehadiran (PDF)
 * Akses: admin/print.php?period=&start=&end=&member_id=
 *
 * Strategi:
 *  1. Deteksi loader domPDF pada beberapa struktur folder umum.
 *  2. Bila domPDF OK → render PDF (stream inline di tab baru).
 *  3. Bila domPDF gagal/tidak ada → FALLBACK: halaman HTML siap-cetak
 *     dengan dialog cetak browser (Simpan sebagai PDF) — tombol Cetak
 *     tetap berfungsi apa pun kondisinya.
 *  4. ?debug=1 → halaman diagnosa instalasi domPDF.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/rekap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$period   = $_GET['period'] ?? 'bulanan';
$memberId = isset($_GET['member_id']) ? (int) $_GET['member_id'] : 0;
$debug    = isset($_GET['debug']);
$today = today();
if ($period === 'harian')        { $start = $end = $today; }
elseif ($period === 'mingguan')  { $start = date('Y-m-d', strtotime('monday this week')); $end = date('Y-m-d', strtotime('sunday this week')); }
elseif ($period === 'bulanan')   { $start = date('Y-m-01'); $end = date('Y-m-t'); }
else                             { $start = $_GET['start'] ?? $today; $end = $_GET['end'] ?? $today; }

$data = get_rekap_data($gid, $start, $end, $memberId ?: null);
$g = $data['group'];
$t = $data['totals'];

// ---------- Bangun HTML laporan (dipakai PDF & fallback) ----------
// Logo group (upload admin di Seting Group):
//   - domPDF: sematkan sebagai DATA URI base64 (paling aman — domPDF versi lama
//     menganggap path absolut sebagai URL relatif → 404). Konversi ke PNG via GD
//     agar jpg/png/webp semuanya aman dirender domPDF.
//   - fallback cetak browser: cukup URL biasa.
$logoFile = null;
if (!empty($g['logo']) && is_file(UPLOADS_PATH . '/logos/' . $g['logo'])) {
    $logoFile = UPLOADS_PATH . '/logos/' . $g['logo'];
}

$logoPdfTag = '';
if ($logoFile && extension_loaded('gd')) {
    // Ubah ukuran + re-encode ke PNG (didukung penuh domPDF)
    $info = @getimagesize($logoFile);
    if ($info) {
        [$w, $h, $type] = $info;
        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($logoFile),
            IMAGETYPE_PNG  => @imagecreatefrompng($logoFile),
            IMAGETYPE_WEBP => (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($logoFile) : false),
            IMAGETYPE_GIF  => @imagecreatefromgif($logoFile),
            default => false,
        };
        if ($src) {
            $scale = min(1, 300 / max($w, $h)); // kop cukup 300px
            $nw = max(1, (int) ($w * $scale));
            $nh = max(1, (int) ($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $cacheDir = UPLOADS_PATH . '/dompdf_cache';
            if (!is_dir($cacheDir)) { @mkdir($cacheDir, 0755, true); }
            $pngPath = $cacheDir . '/logo_embed.png';
            if (@imagepng($dst, $pngPath, 6)) {
                $bin = @file_get_contents($pngPath);
                if ($bin !== false) {
                    $logoPdfTag = '<img src="data:image/png;base64,' . base64_encode($bin) . '" style="height:54px;">';
                }
            }
            imagedestroy($dst);
            imagedestroy($src);
        }
    }
}
if ($logoPdfTag === '' && $logoFile) {
    // Tanpa GD: sematkan bytes asli bila mime didukung domPDF
    $bin = @file_get_contents($logoFile);
    if ($bin !== false) {
        $mime = function_exists('mime_content_type') ? (mime_content_type($logoFile) ?: 'image/jpeg') : 'image/jpeg';
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            $logoPdfTag = '<img src="data:' . $mime . ';base64,' . base64_encode($bin) . '" style="height:54px;">';
        }
    }
}
$logoWebTag = $logoFile ? '<img src="' . e(UPLOADS_URL . '/logos/' . $g['logo']) . '" style="height:54px;">' : '';

$rows = '';
foreach ($data['rows'] as $r) {
    $rows .= '<tr>
        <td>' . e($r['name']) . '</td>
        <td>' . e($r['jabatan']) . '</td>
        <td style="text-align:center">' . $r['hadir'] . '</td>
        <td style="text-align:center">' . $r['terlambat'] . '</td>
        <td style="text-align:center">' . $r['ijin'] . '</td>
        <td style="text-align:center">' . $r['sakit'] . '</td>
        <td style="text-align:center">' . $r['alpha'] . '</td>
        <td style="text-align:center">' . $r['kehadiran'] . '%</td>
    </tr>';
}

$html = '
<!DOCTYPE html><html><head><meta charset="utf-8"><style>
  body{font-family:Helvetica,Arial,sans-serif;font-size:12px;color:#0f172a;}
  .kop{border-bottom:3px solid #4f46e5;padding-bottom:10px;margin-bottom:14px;}
  .kop table{width:100%;border-collapse:collapse;}
  .kop td{border:0;padding:0;}
  .kop h2{margin:0;font-size:18px;color:#4f46e5;}
  .kop p{margin:2px 0;color:#475569;font-size:11px;}
  h3{margin:0 0 8px;}
  table{width:100%;border-collapse:collapse;margin-top:8px;}
  th,td{border:1px solid #cbd5e1;padding:5px 7px;font-size:11px;}
  th{background:#eef2ff;color:#312e81;text-align:left;}
  tfoot td{font-weight:bold;background:#f1f5f9;}
  .meta{font-size:11px;color:#475569;margin-bottom:6px;}
  .print-note{display:none;}
  @media print { .print-note{display:block;} }
</style></head><body>
  <div class="kop"><table><tr><!--LOGO_CELL-->
    <td>
      <h2>' . e($g['name']) . '</h2>
      <p>' . e($g['address'] ?? '') . '</p>
      <p>Telp: ' . e($g['phone'] ?? '-') . '</p>
    </td></tr></table></div>
  <h3>Rekap Kehadiran</h3>
  <div class="meta">Periode: ' . e(tgl_id($start)) . ' – ' . e(tgl_id($end)) . '  |  Hari Kerja: ' . $data['period']['weekdays'] . '  |  Dicetak: ' . date('d M Y H:i') . '</div>
  <table>
    <thead><tr><th>Anggota</th><th>Jabatan</th><th>Hadir</th><th>Terlambat</th><th>Ijin</th><th>Sakit</th><th>Alpha</th><th>% Keh.</th></tr></thead>
    <tbody>' . $rows . '</tbody>
    <tfoot><tr><td colspan="2">TOTAL</td><td style="text-align:center">' . $t['hadir'] . '</td><td style="text-align:center">' . $t['terlambat'] . '</td><td style="text-align:center">' . $t['ijin'] . '</td><td style="text-align:center">' . $t['sakit'] . '</td><td style="text-align:center">' . $t['alpha'] . '</td><td></td></tr></tfoot>
  </table>
  <p style="margin-top:24px;font-size:10px;color:#94a3b8;">Dokumen dicetak otomatis oleh HadirQu — Sistem Presensi Multi-Group.</p>
</body></html>';

// Sisipkan logo sesuai target output
$injectLogo = function (string $tag) use ($html) {
    return str_replace('<!--LOGO_CELL-->', $tag !== '' ? '<td style="width:80px;">' . $tag . '</td>' : '', $html);
};
$htmlPdf = $injectLogo($logoPdfTag);   // untuk domPDF
$htmlWeb = $injectLogo($logoWebTag);   // untuk fallback cetak browser

// ---------- Halaman diagnosa ----------
if ($debug) {
    header('Content-Type: text/plain; charset=utf-8');
    $candidates = [
        LIB_PATH . '/dompdf/autoload.inc.php',
        LIB_PATH . '/dompdf/vendor/autoload.php',
        LIB_PATH . '/dompdf/dompdf/autoload.inc.php',
    ];
    echo "DIAGNOSTA domPDF HadirQu\n";
    echo "PHP version          : " . PHP_VERSION . "\n";
    echo "Ekstensi dom (xml)   : " . (extension_loaded('dom') ? 'ADA' : 'TIDAK ADA (wajib)') . "\n";
    echo "Ekstensi mbstring    : " . (extension_loaded('mbstring') ? 'ADA' : 'TIDAK ADA (wajib)') . "\n";
    echo "Ekstensi gd          : " . (extension_loaded('gd') ? 'ADA' : 'TIDAK ADA') . "\n\n";
    foreach ($candidates as $c) {
        echo "Cari loader : $c => " . (file_exists($c) ? 'DITEMUKAN' : 'tidak ada') . "\n";
    }
    $found = null;
    foreach ($candidates as $c) { if (file_exists($c)) { $found = $c; break; } }
    if ($found) {
        try {
            require_once $found;
            $ok = class_exists('\Dompdf\Dompdf');
            echo "\nClass \\Dompdf\\Dompdf : " . ($ok ? 'TERSEDIA' : 'TIDAK TERSEDIA (dependensi vendor kurang — pakai release zip resmi)') . "\n";
            if (!$ok) {
                echo "\nCek isi folder:\n";
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname($found), FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LIMIT_DEPTH);
                foreach ($it as $f) { echo '  ' . $f->getPathname() . "\n"; if (++$i > 60) { echo "  ...\n"; break; } }
            }
        } catch (Throwable $ex) {
            echo "\nERROR saat memuat loader: " . $ex->getMessage() . "\n";
            echo "(Kemungkinan versi domPDF tidak cocok dengan versi PHP — gunakan domPDF 2.x untuk PHP 7.x/8.0, 3.x untuk PHP 8.1+)\n";
        }
    } else {
        echo "\nLoader domPDF TIDAK DITEMUKAN di semua path.\n";
        echo "Ikuti lib/dompdf/INSTALL.md (Cara A: ekstrak release zip resmi ke lib/dompdf/).\n";
    }
    exit;
}

// ---------- 1) Coba domPDF ----------
$dompdfError = null;
$found = null;
foreach ([LIB_PATH . '/dompdf/autoload.inc.php', LIB_PATH . '/dompdf/vendor/autoload.php', LIB_PATH . '/dompdf/dompdf/autoload.inc.php'] as $c) {
    if (file_exists($c)) { $found = $c; break; }
}

if ($found) {
    try {
        require_once $found;
        if (!class_exists('\Dompdf\Dompdf')) {
            throw new RuntimeException('Class Dompdf\\Dompdf tidak ditemukan — paket domPDF tidak lengkap. Gunakan release zip resmi domPDF (Cara A di lib/dompdf/INSTALL.md).');
        }

        // Direktori cache yang pasti writable (di dalam uploads/)
        $cacheDir = UPLOADS_PATH . '/dompdf_cache';
        if (!is_dir($cacheDir)) { @mkdir($cacheDir, 0755, true); }

        $dompdf = new \Dompdf\Dompdf([
            'isRemoteEnabled' => false,
            'chroot'          => ROOT_PATH,           // izinkan logo di uploads/
            'tempDir'         => is_dir($cacheDir) ? $cacheDir : sys_get_temp_dir(),
            'fontDir'         => is_dir($cacheDir) ? $cacheDir : sys_get_temp_dir(),
            'fontCache'       => is_dir($cacheDir) ? $cacheDir : sys_get_temp_dir(),
        ]);
        $dompdf->loadHtml($htmlPdf);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('rekap_' . str_replace('-', '', $start) . '_' . str_replace('-', '', $end) . '.pdf', ['Attachment' => false]);
        exit;
    } catch (Throwable $ex) {
        error_log('HadirQu print.php domPDF error: ' . $ex->getMessage());
        $dompdfError = $ex->getMessage();
    }
} else {
    $dompdfError = 'Loader domPDF tidak ditemukan (lib/dompdf/). Ikuti lib/dompdf/INSTALL.md.';
}

// ---------- 2) Fallback: halaman siap-cetak browser ----------
$fallback = str_replace(
    '</head>',
    '<style>
        .print-bar { position: fixed; top: 0; left: 0; right: 0; padding: 12px 18px; background: #1D00A5; color: #fff;
                     font: 600 14px/1.4 sans-serif; display: flex; gap: 12px; align-items: center; z-index: 9; }
        .print-bar button { padding: 8px 16px; border: 0; border-radius: 8px; background: #fff; color: #1D00A5;
                            font: 600 14px sans-serif; cursor: pointer; }
        .print-bar .why { font-weight: 400; opacity: .85; font-size: 12px; }
        body { padding-top: 56px; }
        @media print { .print-bar { display: none; } body { padding-top: 0; } }
    </style>
    <script>
        window.onload = function () { setTimeout(function () { window.print(); }, 300); };
    </script></head>',
    $htmlWeb
);
$fallback = str_replace(
    '<body>',
    '<body><div class="print-bar"><button onclick="window.print()">🖨️ Cetak / Simpan PDF</button>'
        . '<span>Pilih “Save as PDF” pada dialog cetak browser.</span>'
        . '<span class="why">(PDF otomatis via domPDF tidak tersedia' . ($dompdfError ? ': ' . e(function_exists('mb_strimwidth') ? mb_strimwidth($dompdfError, 0, 110, '…') : substr($dompdfError, 0, 110)) : '') . ')</span></div>',
    $fallback
);
echo $fallback;
exit;
