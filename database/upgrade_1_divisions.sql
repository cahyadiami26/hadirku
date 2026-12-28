-- ============================================================
-- HadirQu — Upgrade 1: Master Divisi/Bagian per group
-- Jalankan SEKALI pada database yang SUDAH di-import sebelumnya:
--   mysql -u root -p hadirku < database/upgrade_1_divisions.sql
-- (Instalasi baru tidak perlu — install.sql sudah memuat ini.)
-- ============================================================

CREATE TABLE IF NOT EXISTS `divisions` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`   INT UNSIGNED NOT NULL,
  `name`       VARCHAR(80)  NOT NULL COMMENT 'nama divisi/bagian',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_division` (`group_id`, `name`),
  KEY `idx_div_group` (`group_id`),
  CONSTRAINT `fk_div_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed otomatis: nilai divisi/bagian yang sudah dipakai di data anggota
INSERT IGNORE INTO `divisions` (`group_id`, `name`)
SELECT DISTINCT `group_id`, `divisi`
FROM `members`
WHERE `divisi` IS NOT NULL AND `divisi` <> '';
