-- ============================================================
-- HadirQu — Upgrade 2: Kuota maksimum anggota per group
-- Jalankan SEKALI pada database yang SUDAH di-import sebelumnya:
--   mysql -u root -p hadirku < database/upgrade_2_max_members.sql
-- (Instalasi baru tidak perlu — install.sql sudah memuat ini.)
-- ============================================================

ALTER TABLE `groups`
  ADD COLUMN `max_members` INT UNSIGNED DEFAULT NULL
    COMMENT 'kuota maksimum anggota; NULL = tak terbatas'
    AFTER `logo`;

-- Nilai awal: NULL (tak terbatas) — atur per group dari menu Superadmin → Data Group.
