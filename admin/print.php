<?php
/**
 * HadirQu — Admin Group: Cetak Rekap Kehadiran (PDF via domPDF)
 * Akses: admin/print.php?period=&start=&end=&member_id=
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/rekap.php';
$u = require_role('admin');
$gid = (int) $u['group_id'];

$period = $_GET['period'] ?? 'bulanan';
$memberId = isset($_GET['member_id']) ? (int) $_GET['member_id'] : 0;
$today = today();
if ($period === 'harian')        { $start = $end = $today; }
elseif ($period === 'mingguan')  { $start = date('Y-m-d', strtotime('monday this week')); $end = date('Y-m-d', strtotime('sunday this week')); }
elseif ($period === 'bulanan')   { $start = date('Y-m-01'); $end = date('Y-m-t'); }
else                            { $start = $_GET['start'] ?? $today; $end = $_GET['end'] ?? $today; }

$data = get_rekap_data($gid, $start, $end, $memberId ?: null);
$g = $data['group'];

// --- Cek domPDF ---
$dompdfPath = LIB_PATH . '/dompdf/autoload.inc.php';
if (!file_exists($dompdfPath)) {
    http_response_code(500);
    exit('Library domPDF belum terpasang. Jalankan petunjuk di lib/dompdf/INSTALL.md (letakkan ke lib/dompdf/).');
}
require_once $dompdfPath;
use Dompdf\Dompdf;

$logoTag = '';
if (!empty($g['logo']) && file_exists(UPLOADS_PATH . '/logos/' . $g['logo'])) {
    $logoTag = '<img src="' . realpath(UPLOADS_PATH . '/logos/' . $g['logo']) . '" style="height:54px;">';
}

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
$t = $data['totals'];

$html = '
<!DOCTYPE html><html><head><meta charset="utf-8"><style>
  body{font-family:Helvetica,Arial,sans-serif;font-size:12px;color:#0f172a;}
  .kop{border-bottom:3px solid #4f46e5;padding-bottom:10px;margin-bottom:14px;display:flex;align-items:center;gap:14px;}
  .kop h2{margin:0;font-size:18px;color:#4f46e5;}
  .kop p{margin:2px 0;color:#475569;font-size:11px;}
  h3{margin:0 0 8px;}
  table{width:100%;border-collapse:collapse;margin-top:8px;}
  th,td{border:1px solid #cbd5e1;padding:5px 7px;font-size:11px;}
  th{background:#eef2ff;color:#312e81;text-align:left;}
  tfoot td{font-weight:bold;background:#f1f5f9;}
  .meta{font-size:11px;color:#475569;margin-bottom:6px;}
</style></head><body>
  <div class="kop">' . $logoTag . '
    <div>
      <h2>' . e($g['name']) . '</h2>
      <p>' . e($g['address'] ?? '') . '</p>
      <p>Telp: ' . e($g['phone'] ?? '-') . '</p>
    </div>
  </div>
  <h3>Rekap Kehadiran</h3>
  <div class="meta">Periode: ' . e(tgl_id($start)) . ' – ' . e(tgl_id($end)) . '  |  Hari Kerja: ' . $data['period']['weekdays'] . '  |  Dicetak: ' . date('d M Y H:i') . '</div>
  <table>
    <thead><tr><th>Anggota</th><th>Jabatan</th><th>Hadir</th><th>Terlambat</th><th>Ijin</th><th>Sakit</th><th>Alpha</th><th>% Keh.</th></tr></thead>
    <tbody>' . $rows . '</tbody>
    <tfoot><tr><td colspan="2">TOTAL</td><td style="text-align:center">' . $t['hadir'] . '</td><td style="text-align:center">' . $t['terlambat'] . '</td><td style="text-align:center">' . $t['ijin'] . '</td><td style="text-align:center">' . $t['sakit'] . '</td><td style="text-align:center">' . $t['alpha'] . '</td><td></td></tr></tfoot>
  </table>
  <p style="margin-top:24px;font-size:10px;color:#94a3b8;">Dokumen dicetak otomatis oleh HadirQu — Sistem Presensi Multi-Group.</p>
</body></html>';

$dompdf = new Dompdf(['isRemoteEnabled' => false]);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('rekap_' . str_replace('-', '', $start) . '_' . str_replace('-', '', $end) . '.pdf', ['Attachment' => true]);
exit;
