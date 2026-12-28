-- ============================================================
-- HadirQu — Skema Database
-- Multi-group / multi-institusi presensi system
-- MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `hadirku`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `hadirku`;

-- ------------------------------------------------------------
-- Superadmin (pengelola tertinggi, lintas group)
-- ------------------------------------------------------------
CREATE TABLE `superadmin` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'bcrypt hash',
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_superadmin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Groups / Institusi
-- ------------------------------------------------------------
CREATE TABLE `groups` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(150) NOT NULL,
  `address`     TEXT         NULL,
  `phone`       VARCHAR(30)  DEFAULT NULL,
  `logo`        VARCHAR(255) DEFAULT NULL COMMENT 'path file logo di uploads/logos',
  `max_members` INT UNSIGNED DEFAULT NULL COMMENT 'kuota maksimum anggota; NULL = tak terbatas',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_groups_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Group settings (toleransi, mode presensi, geofence, fonnte, kompresi)
-- ------------------------------------------------------------
CREATE TABLE `group_settings` (
  `group_id`            INT UNSIGNED NOT NULL,
  `tolerance_minutes`   INT UNSIGNED NOT NULL DEFAULT 15 COMMENT 'toleransi keterlambatan',
  `presence_mode`       ENUM('terminal','phone','both') NOT NULL DEFAULT 'both',
  `geofence_lat`        DECIMAL(10,8) DEFAULT NULL,
  `geofence_lng`        DECIMAL(11,8) DEFAULT NULL,
  `geofence_radius`     INT UNSIGNED DEFAULT 100 COMMENT 'meter',
  `selfie_quality`      TINYINT UNSIGNED NOT NULL DEFAULT 70 COMMENT '0-100 kualitas kompresi',
  `fonnte_token`        VARCHAR(255) DEFAULT NULL COMMENT 'token API Fonnte',
  `fonnte_number`       VARCHAR(30)  DEFAULT NULL COMMENT 'nomor pengirim/Admin WA',
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by`          INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`group_id`),
  CONSTRAINT `fk_gs_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Master Divisi / Bagian (per group)
-- Dipakai sebagai pilihan divisi pada form anggota & penugasan shift per divisi.
-- ------------------------------------------------------------
CREATE TABLE `divisions` (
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

-- ------------------------------------------------------------
-- Admins (milik satu group)
-- ------------------------------------------------------------
CREATE TABLE `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`   INT UNSIGNED NOT NULL,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'bcrypt hash',
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(120) DEFAULT NULL,
  `phone`      VARCHAR(30)  DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  KEY `idx_admins_group` (`group_id`),
  CONSTRAINT `fk_admins_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Members / Karyawan
-- ------------------------------------------------------------
CREATE TABLE `members` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`   INT UNSIGNED NOT NULL,
  `name`       VARCHAR(120) NOT NULL,
  `address`    TEXT         NULL,
  `phone`      VARCHAR(30)  DEFAULT NULL,
  `email`      VARCHAR(120) DEFAULT NULL,
  `password`   VARCHAR(255) DEFAULT NULL COMMENT 'login karyawan (bcrypt); nullable, diisi admin',
  `jabatan`    VARCHAR(80)  DEFAULT NULL COMMENT 'posisi/jabatan',
  `divisi`     VARCHAR(80)  DEFAULT NULL COMMENT 'divisi/bagian',
  `atasan_id`  INT UNSIGNED DEFAULT NULL COMMENT 'member id atasan langsung',
  `rfid1`      VARCHAR(32)  DEFAULT NULL COMMENT 'UID kartu 1',
  `rfid2`      VARCHAR(32)  DEFAULT NULL COMMENT 'UID kartu 2',
  `photo`      VARCHAR(255) DEFAULT NULL COMMENT 'foto profil anggota',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_members_group` (`group_id`),
  KEY `idx_members_rfid1` (`rfid1`),
  KEY `idx_members_rfid2` (`rfid2`),
  KEY `idx_members_atasan` (`atasan_id`),
  CONSTRAINT `fk_members_group`  FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_atasan` FOREIGN KEY (`atasan_id`) REFERENCES `members`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Terminals (ESP32) milik group — dikenali via HWID
-- ------------------------------------------------------------
CREATE TABLE `terminals` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`   INT UNSIGNED NOT NULL,
  `hwid`       VARCHAR(8)   NOT NULL COMMENT '4 digit hex, unik',
  `name`       VARCHAR(100) NOT NULL,
  `location`   VARCHAR(150) DEFAULT NULL,
  `status`     ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_seen`  DATETIME     DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_terminals_hwid` (`hwid`),
  KEY `idx_terminals_group` (`group_id`),
  CONSTRAINT `fk_terminals_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Schedules / Shift template
-- ------------------------------------------------------------
CREATE TABLE `schedules` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`    INT UNSIGNED NOT NULL,
  `name`        VARCHAR(80)  NOT NULL COMMENT 'nama shift',
  `start_time`  TIME         NOT NULL COMMENT 'jam masuk',
  `end_time`    TIME         NOT NULL COMMENT 'jam keluar',
  `break_start` TIME         DEFAULT NULL,
  `break_end`   TIME         DEFAULT NULL,
  `color`       VARCHAR(7)   DEFAULT '#3b82f6' COMMENT 'warna calendar',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`  INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_schedules_group` (`group_id`),
  CONSTRAINT `fk_schedules_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Schedule assignments (ke individu atau divisi)
-- ------------------------------------------------------------
CREATE TABLE `schedule_assignments` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`      INT UNSIGNED NOT NULL,
  `schedule_id`   INT UNSIGNED NOT NULL,
  `member_id`     INT UNSIGNED DEFAULT NULL COMMENT 'null = berlaku ke divisi',
  `divisi`        VARCHAR(80)  DEFAULT NULL COMMENT 'jika member_id null',
  `valid_from`    DATE         NOT NULL,
  `valid_to`      DATE         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by`    INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sa_group` (`group_id`),
  KEY `idx_sa_member` (`member_id`),
  KEY `idx_sa_divisi` (`divisi`),
  CONSTRAINT `fk_sa_group`    FOREIGN KEY (`group_id`)    REFERENCES `groups`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_sa_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `schedules`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sa_member`   FOREIGN KEY (`member_id`)   REFERENCES `members`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Attendance (log kehadiran)
-- ------------------------------------------------------------
CREATE TABLE `attendance` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`    INT UNSIGNED NOT NULL,
  `member_id`   INT UNSIGNED NOT NULL,
  `terminal_id` INT UNSIGNED DEFAULT NULL COMMENT 'null jika via ponsel',
  `type`        ENUM('terminal','phone') NOT NULL,
  `direction`   ENUM('in','out') NOT NULL DEFAULT 'in',
  `rfid`        VARCHAR(32)  DEFAULT NULL,
  `latitude`    DECIMAL(10,8) DEFAULT NULL,
  `longitude`   DECIMAL(11,8) DEFAULT NULL,
  `photo`       VARCHAR(255) DEFAULT NULL COMMENT 'selfie (ponsel)',
  `server_time` DATETIME     NOT NULL COMMENT 'waktu server saat dicatat',
  `status`      ENUM('hadir','terlambat','ijin','sakit','alpha','lainnya') NOT NULL DEFAULT 'hadir',
  `note`        VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_att_group` (`group_id`),
  KEY `idx_att_member` (`member_id`),
  KEY `idx_att_time` (`server_time`),
  KEY `idx_att_date` (`server_time`,`member_id`),
  CONSTRAINT `fk_att_group`    FOREIGN KEY (`group_id`)    REFERENCES `groups`(`id`)     ON DELETE CASCADE,
  CONSTRAINT `fk_att_member`   FOREIGN KEY (`member_id`)   REFERENCES `members`(`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_att_terminal` FOREIGN KEY (`terminal_id`) REFERENCES `terminals`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Card changes (immutable — perubahan RFID tidak ubah kehadiran)
-- ------------------------------------------------------------
CREATE TABLE `card_changes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`    INT UNSIGNED NOT NULL,
  `member_id`   INT UNSIGNED NOT NULL,
  `field`       ENUM('rfid1','rfid2') NOT NULL,
  `old_value`   VARCHAR(32) DEFAULT NULL,
  `new_value`   VARCHAR(32) DEFAULT NULL,
  `reason`      VARCHAR(255) DEFAULT NULL,
  `changed_by`  INT UNSIGNED NOT NULL COMMENT 'admin id',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cc_group` (`group_id`),
  KEY `idx_cc_member` (`member_id`),
  CONSTRAINT `fk_cc_group`   FOREIGN KEY (`group_id`)  REFERENCES `groups`(`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_cc_member`  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Leave / schedule-change requests (approval atasan)
-- ------------------------------------------------------------
CREATE TABLE `leave_requests` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`     INT UNSIGNED NOT NULL,
  `member_id`    INT UNSIGNED NOT NULL COMMENT 'pengaju',
  `type`         ENUM('ijin','sakit','cuti','perubahan_jadwal') NOT NULL,
  `start_date`   DATE         NOT NULL,
  `end_date`     DATE         NOT NULL,
  `reason`       TEXT         NULL,
  `status`       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by`  INT UNSIGNED DEFAULT NULL COMMENT 'atasan (member id)',
  `response_note`VARCHAR(255) DEFAULT NULL,
  `responded_at` DATETIME     DEFAULT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lr_group` (`group_id`),
  KEY `idx_lr_member` (`member_id`),
  KEY `idx_lr_status` (`status`),
  CONSTRAINT `fk_lr_group`   FOREIGN KEY (`group_id`)  REFERENCES `groups`(`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_lr_member`  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Activity log (immutable audit trail)
-- ------------------------------------------------------------
CREATE TABLE `activity_log` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`      INT UNSIGNED DEFAULT NULL,
  `actor_type`    ENUM('superadmin','admin','member','system','terminal') NOT NULL,
  `actor_id`      INT UNSIGNED DEFAULT NULL,
  `action`        VARCHAR(60)  NOT NULL COMMENT 'create/read/update/delete/login/dll',
  `table_name`    VARCHAR(60)  DEFAULT NULL,
  `record_id`     INT UNSIGNED DEFAULT NULL,
  `old_data`      JSON         DEFAULT NULL,
  `new_data`      JSON         DEFAULT NULL,
  `ip_address`    VARCHAR(45)  DEFAULT NULL,
  `user_agent`    VARCHAR(255) DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_group` (`group_id`),
  KEY `idx_al_created` (`created_at`),
  KEY `idx_al_actor` (`actor_type`,`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- API tokens (session API per user)
-- ------------------------------------------------------------
CREATE TABLE `api_tokens` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_type`   ENUM('superadmin','admin','member') NOT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `token`       VARCHAR(64)  NOT NULL,
  `expires_at`  DATETIME     NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_used`   DATETIME     DEFAULT NULL,
  `ip_address`  VARCHAR(45)  DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_token` (`token`),
  KEY `idx_api_user` (`user_type`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Global settings (seting level superadmin, mis. kompresi selfie)
-- ------------------------------------------------------------
CREATE TABLE `global_settings` (
  `key`        VARCHAR(64) NOT NULL,
  `value`      TEXT         NULL,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Seed: 1 superadmin awal (username: superadmin / pass: admin1234)
-- Ganti password segera setelah login pertama.
-- Hash bcrypt: password_hash('admin1234', PASSWORD_BCRYPT)
-- NB: hash lama ($2y$10$92IXUNpkjO0rOQ5byMi.Ye...) ternyata hash dari
--     password 'password' (contoh umum di dokumentasi) — sudah dikoreksi.
-- ------------------------------------------------------------
INSERT INTO `superadmin` (`username`, `password`, `name`, `email`)
VALUES (
  'superadmin',
  '$2y$10$llTsq/UlG7GJNdPi/fUJjOo7rnhx4/csrM0VfBmsrvEo453b4rPv6',
  'Super Administrator',
  'admin@hadirqu.app'
);
