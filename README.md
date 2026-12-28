# HadirQu — Sistem Presensi Multi-Group

Aplikasi web **PWA presensi** (pencatatan kehadiran) multi-group / multi-institusi
dengan **PHP native + MySQL**, laporan PDF via **domPDF** (install manual, tanpa
composer), dan terminal presensi fisik **ESP32 (ArduinoIDE)**.

Presensi dapat dilakukan lewat:
- **Terminal RFID** (ESP32 + LCD 20×4 + WiFi), atau
- **Ponsel** (GPS + Selfie) melalui PWA, atau
- **Keduanya** (diatur per group).

---

## Fitur Utama

| Peran | Capaian |
|-------|---------|
| **Superadmin** | CRUD group, CRUD admin group, lihat anggota, rekap, seting kompresi selfie |
| **Admin Group** | Seting terminal, toleransi keterlambatan, mode presensi + geofence GPS, jadwal/shift (calendar), CRUD anggota, seting data group/logo, perubahan kartu, notif WhatsApp (Fonnte), rekap & cetak PDF |
| **Karyawan** | Dashboard kehadiran, jadwal (calendar), catat presensi, ajukan ijin/perubahan jadwal (approval atasan), approval bawahan |

- Log aktivitas **immutable**; perubahan kartu **tidak mengubah** data kehadiran.
- **API endpoint** untuk aplikasi Android (login + aksi).

---

## Persyaratan Server

- PHP ≥ 8.0 (ekstensi: `mysqli`, `gd`, `curl`, `json`, `mbstring`).
- MySQL ≥ 5.7 / MariaDB ≥ 10.3.
- Web server (Apache/Nginx) dengan `mod_rewrite` (opsional).
- Ekstensi GD aktif (untuk kompresi selfie).

---

## Instalasi

### 1. Letakkan file
Letakkan seluruh isi repo ke direktori web (mis. `htdocs/hadirku` atau `/var/www/hadirku`).

### 2. Buat database
```bash
mysql -u root -p
CREATE DATABASE hadirku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
mysql -u root -p hadirku < database/install.sql
```

### 3. Setel koneksi database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'password_anda');
define('DB_NAME', 'hadirku');
```

### 4. Install domPDF secara manual (tanpa composer)
Library domPDF diletakkan di `lib/dompdf/`. Cara cepat:
```bash
cd lib
# Unduh rilis domPDF (contoh v2.x) dan ekstrak ke lib/dompdf
# Pastikan struktur: lib/dompdf/vendor/autoload.php  (atau src/)
```
> Detail & langkah resmi ada di `lib/dompdf/INSTALL.md` (dibuat pada batch
> implementasi cetak PDF). Pastikan ekstensi `dom` (php-xml) & `mbstring` aktif.

### 5. Izin folder uploads
```bash
chmod -R 755 uploads
chmod 755 assets
```
Agar logo & selfie dapat disimpan dan dibaca.

### 6. Akses & login awal
Buka `http://domain-anda/index.php`.

**Akun superadmin awal (seed):**
- Username: `superadmin`
- Password: `admin1234`

> ⚠️ Segera ganti password setelah login pertama.

---

## Struktur Folder

```
hadirku/
├── index.php            # Portal login (pilih peran)
├── config/              # config.php, database.php
├── includes/            # functions, auth, header, footer, activity_log, bootstrap
├── assets/              # css, js, manifest, ikon PWA
├── lib/dompdf/          # library domPDF (manual)
├── uploads/             # logos/, selfies/
├── database/install.sql # skema database
├── superadmin/          # modul superadmin
├── admin/               # modul admin group
├── karyawan/            # modul karyawan (PWA)
├── api/                 # endpoint API (JSON)
├── firmware/            # sketch ESP32 (ArduinoIDE)
├── projects.md          # rancangan projek
├── progress.md          # progres per batch
└── README.md
```

---

## Terminal Presensi (ESP32)

Lihat `firmware/presensi_terminal/presensi_terminal.ino`.
- Atur **HWID** 4 digit hex di sketch.
- Pertama kali (WiFi kosong) ESP32 masuk mode **AP** (`presensiterminal_<HWID>`).
  Hubungkan & buka halaman konfigurasi untuk memasukkan SSID/Password WiFi.
- Setelah tersimpan, ESP32 restart & konek ke WiFi, mengambil waktu **NTP**,
  lalu setiap tap RFID mengirim `HWID + RFID` ke server.
- Admin mendaftarkan HWID tersebut ke group melalui menu **Terminal**.

---

## Roadmap Pengerjaan

Lihat `progress.md` untuk status per batch.

| Batch | Isi |
|-------|-----|
| 1 | Fondasi & dokumentasi (✅ selesai) |
| 2 | Core & auth (login 3 peran, dashboard) |
| 3 | Modul Superadmin |
| 4 | Admin: terminal, toleransi, mode presensi, geofence, data group |
| 5 | Admin: jadwal/shift, CRUD anggota, perubahan kartu, Fonnte |
| 6 | Admin: rekap & cetak PDF, notif WhatsApp |
| 7 | Dashboard Karyawan (PWA) |
| 8 | API endpoint |
| 9 | Firmware ESP32 |
| 10 | PWA (service worker), testing, finalisasi |

---

© HadirQu — Sistem Presensi Multi-Group.
