<?php
/**
 * HadirQu — Activity Log (immutable audit trail)
 * ------------------------------------------------------------
 * Mencatat setiap aksi penting ke tabel activity_log.
 * Log ini TIDAK boleh diubah (tidak ada update/delete pada modul UI).
 */
require_once __DIR__ . '/functions.php';

/**
 * Catat aktivitas.
 *
 * @param string $actorType  superadmin|admin|member|system|terminal
 * @param int|null $actorId
 * @param string $action     create|read|update|delete|login|logout|attendance|...
 * @param string|null $tableName
 * @param int|null $recordId
 * @param mixed $oldData
 * @param mixed $newData
 * @param int|null $groupId
 */
function log_activity(
    string $actorType,
    ?int $actorId,
    string $action,
    ?string $tableName = null,
    ?int $recordId = null,
    $oldData = null,
    $newData = null,
    ?int $groupId = null
): void {
    $encode = function ($v) {
        if ($v === null) return null;
        if (is_array($v) || is_object($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
        return $v;
    };
    $ip = get_client_ip();
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $old = $encode($oldData);
    $new = $encode($newData);

    db_query(
        "INSERT INTO activity_log
         (group_id, actor_type, actor_id, action, table_name, record_id, old_data, new_data, ip_address, user_agent)
         VALUES (?,?,?,?,?,?,?,?,?,?)",
        'isiississs',
        [
            $groupId,
            $actorType,
            $actorId,
            $action,
            $tableName,
            $recordId,
            $old,
            $new,
            $ip,
            $ua,
        ]
    );
}
