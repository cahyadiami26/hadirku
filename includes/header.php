<?php
/**
 * HadirQu — Template Header Web UI
 * ------------------------------------------------------------
 * Panggil di awal halaman setelah require bootstrap.
 * Parameter: $pageTitle (string), $active (key menu aktif).
 *
 * Navigasi di-generate berdasarkan peran user (current_user()).
 */
if (!function_exists('hq_nav_items')) {
    function hq_nav_items(array $u): array
    {
        if ($u['type'] === 'superadmin') {
            return [
                'dashboard' => ['label' => 'Dashboard', 'url' => BASE_URL . '/superadmin/index.php', 'icon' => '◧'],
                'groups'    => ['label' => 'Data Group', 'url' => BASE_URL . '/superadmin/groups.php', 'icon' => '▦'],
                'admins'    => ['label' => 'Admin Group', 'url' => BASE_URL . '/superadmin/admins.php', 'icon' => '☰'],
                'members'   => ['label' => 'Anggota', 'url' => BASE_URL . '/superadmin/members.php', 'icon' => '☺'],
                'rekap'     => ['label' => 'Rekap', 'url' => BASE_URL . '/superadmin/rekap.php', 'icon' => '▤'],
                'settings'  => ['label' => 'Seting', 'url' => BASE_URL . '/superadmin/settings.php', 'icon' => '⚙'],
            ];
        }
        if ($u['type'] === 'admin') {
            return [
                'dashboard' => ['label' => 'Dashboard', 'url' => BASE_URL . '/admin/index.php', 'icon' => '◧'],
                'terminals' => ['label' => 'Terminal', 'url' => BASE_URL . '/admin/terminals.php', 'icon' => '⊞'],
                'settings'  => ['label' => 'Seting Group', 'url' => BASE_URL . '/admin/settings.php', 'icon' => '⚙'],
                'schedule'  => ['label' => 'Jadwal/Shift', 'url' => BASE_URL . '/admin/schedules.php', 'icon' => '▦'],
                'divisions' => ['label' => 'Divisi', 'url' => BASE_URL . '/admin/divisions.php', 'icon' => '❖'],
                'members'   => ['label' => 'Anggota', 'url' => BASE_URL . '/admin/members.php', 'icon' => '☺'],
                'cards'     => ['label' => 'Perubahan Kartu', 'url' => BASE_URL . '/admin/cards.php', 'icon' => '⌬'],
                'rekap'     => ['label' => 'Rekap', 'url' => BASE_URL . '/admin/rekap.php', 'icon' => '▤'],
                'notif'     => ['label' => 'WhatsApp', 'url' => BASE_URL . '/admin/notif.php', 'icon' => '✆'],
                'print'     => ['label' => 'Cetak', 'url' => BASE_URL . '/admin/print.php', 'icon' => '⎙'],
            ];
        }
        // member
        return [
            'dashboard' => ['label' => 'Dashboard', 'url' => BASE_URL . '/karyawan/index.php', 'icon' => '◧'],
            'presensi'  => ['label' => 'Catat Presensi', 'url' => BASE_URL . '/karyawan/presensi.php', 'icon' => '⊕'],
            'schedule'  => ['label' => 'Jadwal', 'url' => BASE_URL . '/karyawan/schedule.php', 'icon' => '▦'],
            'attendance'=> ['label' => 'Kehadiran', 'url' => BASE_URL . '/karyawan/attendance.php', 'icon' => '▤'],
            'leave'     => ['label' => 'Pengajuan', 'url' => BASE_URL . '/karyawan/leave.php', 'icon' => '✎'],
            'approvals' => ['label' => 'Approval', 'url' => BASE_URL . '/karyawan/approvals.php', 'icon' => '✓'],
        ];
    }
}

$u = current_user();
$nav = hq_nav_items($u);
$active = $active ?? '';
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(ASSETS_URL) ?>/manifest.webmanifest">
    <link rel="stylesheet" href="<?= e(ASSETS_URL) ?>/css/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-logo">HQ</span>
            <div>
                <div class="brand-name"><?= e(APP_NAME) ?></div>
                <div class="brand-role"><?= e(ucfirst($u['type'])) ?></div>
            </div>
        </div>
        <nav class="nav">
            <?php foreach ($nav as $k => $item): ?>
                <a class="nav-item <?= $k === $active ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                    <span class="nav-icon"><?= e($item['icon']) ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="user-mini">
                <div class="avatar"><?= e(mb_substr($u['name'], 0, 1)) ?></div>
                <div>
                    <div class="um-name"><?= e($u['name']) ?></div>
                    <a class="um-link" href="<?= e(BASE_URL) ?>/logout.php">Keluar</a>
                </div>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <button class="menu-toggle" onclick="document.querySelector('.app').classList.toggle('nav-open')">☰</button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
        </header>
        <div class="content">
<?php
