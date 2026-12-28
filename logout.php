<?php
/**
 * HadirQu — Logout
 */
require_once __DIR__ . '/includes/bootstrap.php';

$u = current_user();
if ($u) {
    log_activity($u['type'], (int) $u['id'], 'logout', null, null, null, null, $u['group_id'] ?? null);
}
do_logout();
redirect(BASE_URL . '/index.php');
