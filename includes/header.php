<?php
/**
 * HadirQu — Template Header Web UI (layout v2, mengikuti referensi code.html)
 * ------------------------------------------------------------
 * Shell: sidebar putih bergrup + topbar (brand, judul halaman, chip group + jam WIB).
 * Parameter: $pageTitle (string), $active (key menu aktif).
 */
if (!function_exists('hq_nav_items')) {
    function hq_nav_items(array $u): array
    {
        if ($u['type'] === 'superadmin') {
            return [
                'dashboard' => ['label' => 'Dashboard',     'url' => BASE_URL . '/superadmin/index.php',    'icon' => 'dashboard'],
                'groups'    => ['label' => 'Data Group',    'url' => BASE_URL . '/superadmin/groups.php',   'icon' => 'apartment'],
                'admins'    => ['label' => 'Admin Group',   'url' => BASE_URL . '/superadmin/admins.php',   'icon' => 'manage_accounts'],
                'members'   => ['label' => 'Anggota',       'url' => BASE_URL . '/superadmin/members.php',  'icon' => 'group'],
                'rekap'     => ['label' => 'Rekap',         'url' => BASE_URL . '/superadmin/rekap.php',    'icon' => 'summarize'],
                'settings'  => ['label' => 'Seting',        'url' => BASE_URL . '/superadmin/settings.php', 'icon' => 'settings'],
            ];
        }
        if ($u['type'] === 'admin') {
            return [
                'dashboard' => ['label' => 'Dashboard',       'url' => BASE_URL . '/admin/index.php',     'icon' => 'dashboard'],
                'terminals' => ['label' => 'Terminal',        'url' => BASE_URL . '/admin/terminals.php', 'icon' => 'developer_board'],
                'settings'  => ['label' => 'Seting Group',    'url' => BASE_URL . '/admin/settings.php',  'icon' => 'tune'],
                'schedule'  => ['label' => 'Jadwal/Shift',    'url' => BASE_URL . '/admin/schedules.php', 'icon' => 'calendar_month'],
                'divisions' => ['label' => 'Divisi',          'url' => BASE_URL . '/admin/divisions.php', 'icon' => 'workspaces'],
                'members'   => ['label' => 'Anggota',         'url' => BASE_URL . '/admin/members.php',   'icon' => 'group'],
                'cards'     => ['label' => 'Perubahan Kartu', 'url' => BASE_URL . '/admin/cards.php',     'icon' => 'badge'],
                'rekap'     => ['label' => 'Rekap',           'url' => BASE_URL . '/admin/rekap.php',     'icon' => 'summarize'],
                'notif'     => ['label' => 'WhatsApp',        'url' => BASE_URL . '/admin/notif.php',     'icon' => 'chat'],
                'print'     => ['label' => 'Cetak',           'url' => BASE_URL . '/admin/print.php',     'icon' => 'print'],
            ];
        }
        // member
        return [
            'dashboard' => ['label' => 'Dashboard',      'url' => BASE_URL . '/karyawan/index.php',    'icon' => 'dashboard'],
            'presensi'  => ['label' => 'Catat Presensi', 'url' => BASE_URL . '/karyawan/presensi.php', 'icon' => 'fingerprint'],
            'schedule'  => ['label' => 'Jadwal',         'url' => BASE_URL . '/karyawan/schedule.php', 'icon' => 'calendar_month'],
            'attendance'=> ['label' => 'Kehadiran',      'url' => BASE_URL . '/karyawan/attendance.php','icon' => 'fact_check'],
            'leave'     => ['label' => 'Pengajuan',      'url' => BASE_URL . '/karyawan/leave.php',    'icon' => 'edit_note'],
            'approvals' => ['label' => 'Approval',       'url' => BASE_URL . '/karyawan/approvals.php','icon' => 'task_alt'],
        ];
    }
}

if (!function_exists('hq_nav_sections')) {
    /**
     * Pengelompokan menu per peran (label section => [keys]).
     */
    function hq_nav_sections(string $type): array
    {
        if ($type === 'superadmin') {
            return [
                'Ringkasan'        => ['dashboard'],
                'Group & Pengguna' => ['groups', 'admins', 'members'],
                'Laporan & Seting' => ['rekap', 'settings'],
            ];
        }
        if ($type === 'admin') {
            return [
                'Ringkasan'            => ['dashboard'],
                'Organisasi'           => ['terminals', 'settings', 'schedule', 'divisions', 'members', 'cards'],
                'Laporan & Integrasi'  => ['rekap', 'notif', 'print'],
            ];
        }
        return [
            'Menu Saya' => ['dashboard', 'presensi', 'schedule', 'attendance', 'leave', 'approvals'],
        ];
    }
}

$u = current_user();
$nav = hq_nav_items($u);
$navSections = hq_nav_sections($u['type']);
$active = $active ?? '';
$pageTitle = $pageTitle ?? APP_NAME;

// Nama + logo group (untuk chip di topbar) & label peran
$groupName = '';
$groupLogo = '';
if ($u['type'] === 'admin' || $u['type'] === 'member') {
    $gr = db_row("SELECT name, logo FROM groups WHERE id = ?", 'i', [(int) $u['group_id']]);
    $groupName = $gr ? $gr['name'] : '';
    if ($gr && !empty($gr['logo']) && is_file(UPLOADS_PATH . '/logos/' . $gr['logo'])) {
        $groupLogo = UPLOADS_URL . '/logos/' . $gr['logo'];
    }
}
$roleLabels = ['superadmin' => 'Superadmin', 'admin' => 'Admin Group', 'member' => 'Karyawan'];
$roleLabel = $roleLabels[$u['type']] ?? ucfirst($u['type']);

// Inisial avatar: huruf pertama 2 kata pertama nama
$initials = '';
foreach (preg_split('/\s+/', trim($u['name'])) as $w) {
    if ($w !== '') $initials .= mb_strtoupper(mb_substr($w, 0, 1));
    if (mb_strlen($initials) >= 2) break;
}
if ($initials === '') $initials = 'HQ';

// Logo brand (uploads/logos/logo_hadirqu.png) — fallback teks HQ bila tidak ada
$brandLogoHas = is_file(UPLOADS_PATH . '/logos/' . BRAND_LOGO_FILE);
$brandLogoUrl = UPLOADS_URL . '/logos/' . BRAND_LOGO_FILE;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(ASSETS_URL) ?>/manifest.webmanifest">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= e(ASSETS_URL) ?>/css/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div>
            <div class="brand">
                <span class="brand-logo<?= $brandLogoHas ? ' has-img' : '' ?>">
                    <?php if ($brandLogoHas): ?>
                        <img src="<?= e($brandLogoUrl) ?>" alt="Logo <?= e(APP_NAME) ?>">
                    <?php else: ?>HQ<?php endif; ?>
                </span>
                <div>
                    <div class="brand-name"><?= e(APP_NAME) ?></div>
                    <div class="brand-role"><?= e($roleLabel) ?></div>
                </div>
            </div>
            <nav class="nav" id="sidebarNav" aria-label="Menu utama HadirQu">
                <?php foreach ($navSections as $secLabel => $keys): ?>
                    <div class="nav-sec">
                        <p class="nav-label"><?= e($secLabel) ?></p>
                        <?php foreach ($keys as $k): if (!isset($nav[$k])) continue; $item = $nav[$k]; ?>
                            <a class="nav-item <?= $k === $active ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                                <span class="nav-icon ms <?= $k === $active ? 'fill' : '' ?>" aria-hidden="true"><?= e($item['icon']) ?></span>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="sidebar-foot">
            <div class="user-mini">
                <div>
                    <div class="avatar" role="img" aria-label="Inisial <?= e($u['name']) ?>"><?= e($initials) ?></div>
                    <div>
                        <div class="um-name"><?= e($u['name']) ?></div>
                        <div class="um-role"><?= e($roleLabel) ?></div>
                    </div>
                </div>
                <a class="logout-btn" href="<?= e(BASE_URL) ?>/logout.php" aria-label="Keluar dari akun" title="Keluar">
                    <span class="ms" aria-hidden="true">logout</span>
                </a>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <button class="menu-toggle" aria-label="Buka / tutup menu" aria-expanded="false" aria-controls="sidebarNav">
                <span class="ms" aria-hidden="true">menu</span>
            </button>
            <div class="topbar-brand">
                <span class="topbar-mark"><span class="ms fill" aria-hidden="true">fingerprint</span></span>
                <span class="topbar-title">HADIRQU</span>
            </div>
            <p class="page-title"><?= e($pageTitle) ?></p>
            <div class="topbar-right">
                <div class="chip">
                    <?php if ($groupLogo !== ''): ?>
                        <img class="chip-logo" src="<?= e($groupLogo) ?>" alt="Logo group">
                    <?php else: ?>
                        <span class="ms" aria-hidden="true">domain</span>
                    <?php endif; ?>
                    <div>
                        <div class="chip-label"><?= e($groupName !== '' ? $groupName : APP_NAME) ?></div>
                        <div class="chip-sub"><span class="js-clock"><?= e(tgl_id(date('Y-m-d H:i:s'), false)) ?></span> · WIB</div>
                    </div>
                </div>
                <div class="avatar" role="img" aria-label="Inisial <?= e($u['name']) ?>"><?= e($initials) ?></div>
            </div>
        </header>
        <div class="content">
<?php
