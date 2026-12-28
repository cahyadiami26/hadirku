-- ============================================================
-- HadirQu — Perbaikan password superadmin
-- ============================================================
-- GEJALA: login superadmin dengan superadmin / admin1234 selalu gagal.
-- PENYEBAB: hash bcrypt di install.sql versi awal bukan hash dari
--           'admin1234', melainkan hash dari password 'password'.
-- SOLUSI: jalankan pernyataan UPDATE di bawah pada database yang
--         SUDAH di-import sebelumnya. Untuk instalasi baru,
--         install.sql sudah diperbaiki — tidak perlu file ini.
--
-- Setelah dijalankan, login kembali menjadi:
--   username : superadmin
--   password : admin1234
-- ============================================================

UPDATE `superadmin`
SET `password` = '$2y$10$llTsq/UlG7GJNdPi/fUJjOo7rnhx4/csrM0VfBmsrvEo453b4rPv6'
WHERE `username` = 'superadmin';

-- (Opsional) Ingin password pilihan sendiri? Buat hash-nya di server Anda:
--   php -r "echo password_hash('PASSWORD_BARU_ANDA', PASSWORD_BCRYPT), PHP_EOL;"
-- lalu ganti nilai di atas dengan hash hasil perintah tersebut.
--
-- Jalankan:
--   mysql -u root -p hadirku < database/fix_superadmin_password.sql
