<?php
/**
 * HadirQu — Portal Login (pilih peran)
 */
require_once __DIR__ . '/includes/bootstrap.php';

// Sudah login → arahkan ke dashboard masing-masing
if (is_logged_in()) {
    $u = current_user();
    $map = [
        'superadmin' => BASE_URL . '/superadmin/index.php',
        'admin'      => BASE_URL . '/admin/index.php',
        'member'     => BASE_URL . '/karyawan/index.php',
    ];
    redirect($map[$u['type']] ?? BASE_URL . '/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role       = $_POST['role'] ?? '';
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($role === 'superadmin') {
        $u = db_row("SELECT * FROM superadmin WHERE username = ?", 's', [$identifier]);
        if ($u && verify_pass($password, $u['password'])) {
            do_login('superadmin', $u);
            log_activity('superadmin', (int) $u['id'], 'login', 'superadmin', (int) $u['id']);
            redirect(BASE_URL . '/superadmin/index.php');
        }
    } elseif ($role === 'admin') {
        $u = db_row("SELECT * FROM admins WHERE username = ?", 's', [$identifier]);
        if ($u && verify_pass($password, $u['password'])) {
            do_login('admin', $u, (int) $u['group_id']);
            log_activity('admin', (int) $u['id'], 'login', 'admins', (int) $u['id'], null, null, (int) $u['group_id']);
            redirect(BASE_URL . '/admin/index.php');
        }
    } elseif ($role === 'member') {
        $u = db_row("SELECT * FROM members WHERE phone = ?", 's', [$identifier]);
        if ($u && !empty($u['password']) && verify_pass($password, $u['password'])) {
            do_login('member', $u, (int) $u['group_id']);
            log_activity('member', (int) $u['id'], 'login', 'members', (int) $u['id'], null, null, (int) $u['group_id']);
            redirect(BASE_URL . '/karyawan/index.php');
        }
    }
    $error = 'Username / nomor telepon atau password salah.';
}

$role = $role ?? 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title>Login · <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(ASSETS_URL) ?>/manifest.webmanifest">
    <link rel="stylesheet" href="<?= e(ASSETS_URL) ?>/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <?php
        $brandLogoHas = is_file(UPLOADS_PATH . '/logos/' . BRAND_LOGO_FILE);
        $brandLogoUrl = UPLOADS_URL . '/logos/' . BRAND_LOGO_FILE;
        ?>
        <div class="brand-logo<?= $brandLogoHas ? ' has-img' : '' ?>">
            <?php if ($brandLogoHas): ?>
                <img src="<?= e($brandLogoUrl) ?>" alt="Logo <?= e(APP_NAME) ?>">
            <?php else: ?>HQ<?php endif; ?>
        </div>
        <h1><?= e(APP_NAME) ?></h1>
        <p class="tag"><?= e(APP_TAGLINE) ?></p>

        <div class="role-tabs" id="roleTabs">
            <button type="button" data-role="member" class="<?= $role==='member'?'active':'' ?>">Karyawan</button>
            <button type="button" data-role="admin" class="<?= $role==='admin'?'active':'' ?>">Admin</button>
            <button type="button" data-role="superadmin" class="<?= $role==='superadmin'?'active':'' ?>">Superadmin</button>
        </div>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="role" id="roleInput" value="<?= e($role) ?>">
            <div class="field">
                <label id="identLabel">Username</label>
                <input type="text" name="identifier" id="identifier" autocomplete="username"
                       placeholder="Username admin" value="<?= e($identifier ?? '') ?>" required>
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" autocomplete="current-password" placeholder="Password" required>
            </div>
            <button class="btn block" type="submit">Masuk</button>
        </form>

        <p class="muted text-center" style="margin-top:16px;font-size:12px;">
            Superadmin awal: <b>superadmin</b> / <b>admin1234</b>
        </p>
    </div>
</div>

<script>
(function () {
  var tabs = document.querySelectorAll('#roleTabs button');
  var roleInput = document.getElementById('roleInput');
  var identLabel = document.getElementById('identLabel');
  var ident = document.getElementById('identifier');
  var labels = { member: 'Nomor Telepon', admin: 'Username', superadmin: 'Username' };
  var ph     = { member: '08xxxxxxxxxx', admin: 'Username admin', superadmin: 'Username superadmin' };
  tabs.forEach(function (b) {
    b.addEventListener('click', function () {
      tabs.forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
      var r = b.getAttribute('data-role');
      roleInput.value = r;
      identLabel.textContent = labels[r];
      ident.placeholder = ph[r];
      ident.value = '';
      ident.focus();
    });
  });
})();
</script>
</body>
</html>
