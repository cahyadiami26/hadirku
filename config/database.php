<?php
/**
 * HadirQu — Koneksi Database (mysqli)
 * ------------------------------------------------------------
 * Sesuaikan kredensial di bawah sebelum install.
 */
require_once __DIR__ . '/config.php';

// === SESUAIKAN INI DENGAN SERVER ANDA ===
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'hadirku');
define('DB_USER', 'root');
define('DB_PASS', '');
// ========================================

/** @var mysqli|null */
$db = null;

/**
 * Ambil koneksi database (singleton).
 * @return mysqli
 */
function db(): mysqli
{
    global $db;
    if ($db === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
        if ($db->connect_error) {
            // Jangan tampilkan detail error ke publik di produksi.
            error_log('HadirQu DB connect error: ' . $db->connect_error);
            if (PHP_SAPI !== 'cli') {
                http_response_code(500);
            }
            exit('Database connection failed. Periksa config/database.php');
        }
        $db->set_charset('utf8mb4');
    }
    return $db;
}

/**
 * Helper query aman (prepared statement).
 * @param string $sql
 * @param string $types
 * @param array  $params
 * @return mysqli_stmt
 */
function db_query(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($stmt === false) {
        error_log('HadirQu query error: ' . db()->error . " | SQL: $sql");
        throw new RuntimeException('Query preparation failed.');
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/**
 * Ambil satu baris sebagai associative array.
 */
function db_row(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_query($sql, $types, $params);
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

/**
 * Ambil semua baris.
 */
function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_query($sql, $types, $params);
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

/**
 * Insert dan kembalikan last insert id.
 */
function db_insert(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_query($sql, $types, $params);
    $id = $stmt->insert_id;
    $stmt->close();
    return (int) $id;
}

/**
 * Escape html output.
 */
function e($str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}
