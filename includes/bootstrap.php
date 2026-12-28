<?php
/**
 * HadirQu — Bootstrap
 * ------------------------------------------------------------
 * Include ini di BARIS PERTAMA setiap halaman Web UI.
 * Memuat config, database, helper, auth, dan activity_log.
 *
 * Penggunaan:
 *   require_once __DIR__ . '/../includes/bootstrap.php';
 *   // lalu: require_role('admin');  atau  require_auth();
 *   // lalu: require __DIR__ . '/../includes/header.php';
 */
define('HADIRQU_LOADED', true);

// Muat dependensi dengan path absolut agar aman dari mana pun file dipanggil.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/activity_log.php';
require_once __DIR__ . '/notif.php';     // helper WhatsApp Fonnte
require_once __DIR__ . '/presence.php';  // helper pencatatan presensi (web/api/terminal)
require_once __DIR__ . '/calendar.php';  // helper kalender jadwal (dashboard & halaman jadwal)
