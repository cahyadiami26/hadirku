<?php
/**
 * HadirQu — API: Profil user berdasarkan token
 * GET /api/me.php  (Authorization: Bearer <token>)
 */
require_once __DIR__ . '/_bootstrap.php';
$auth = api_require_auth();
json_out(['ok' => true, 'profile' => api_profile($auth)]);
