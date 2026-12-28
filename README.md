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

## Domain Produksi

Aplikasi di-deploy pada: **https://hadirqu.paduapps.web.id**

- `config/config.php` sudah di-set `APP_URL = 'https://hadirqu.paduapps.web.id'` —
  semua URL (link, aset, upload, endpoint API untuk Android) otomatis memakai domain ini,
  juga saat di balik proxy/CDN.
- **Untuk development lokal**, kosongkan `APP_URL` (`define('APP_URL', '');`) agar
  base URL dideteksi otomatis (`localhost`).
- HTTPS **wajib** untuk fitur PWA: install ke home screen, kamera selfie, dan GPS
  hanya aktif di secure context — domain produksi sudah https. ✓
- `.htaccess` disertakan: MIME `manifest+json`, blokir akses langsung `config/`,
  `includes/`, `database/`, `lib/`, serta blok opsional force-HTTPS (aktifkan bila
  hosting belum redirect otomatis).
- Letakkan aplikasi di **document root** domain tersebut (bukan subfolder), sesuai URL di atas.

## Instalasi

### 1. Letakkan file
Letakkan seluruh isi repo di **document root** domain produksi
(`https://hadirqu.paduapps.web.id`), mis. `/var/www/html` atau `public_html/`.
Bila aplikasi diletakkan di subfolder, sesuaikan `APP_URL` di `config/config.php`.
Untuk development lokal, kosongkan `APP_URL` agar dideteksi otomatis.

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

> 🔧 **Tidak bisa login superadmin?** Jika database sudah di-import dari versi
> `install.sql` sebelum perbaikan (hash seed awal ternyata bukan hash dari
> `admin1234`), jalankan sekali:
> ```bash
> mysql -u root -p hadirku < database/fix_superadmin_password.sql
> ```
> Instalasi baru tidak memerlukan ini.

---

## Struktur Folder

```
hadirku/
├── index.php            # Portal login (pilih peran)
├── sw.js                # Service Worker (PWA)
├── config/              # config.php, database.php
├── includes/            # functions, auth, header, footer, activity_log, rekap, notif, presence
├── assets/              # css, js, manifest, ikon PWA
├── lib/dompdf/          # library domPDF (manual)
├── uploads/             # logos/, selfies/
├── database/install.sql # skema database
├── superadmin/          # modul superadmin
├── admin/               # modul admin group
├── karyawan/            # modul karyawan (PWA)
├── api/                 # endpoint API (JSON) + API.md
├── firmware/            # sketch ESP32 (ArduinoIDE)
├── projects.md          # rancangan projek
├── progress.md          # progres per batch
└── README.md
```

---

## API (untuk Aplikasi Android / integrasi)

Semua endpoint JSON, dokumentasi lengkap di **`api/API.md`**. Ringkas:

| Endpoint | Metode | Fungsi |
|---|---|---|
| `/api/login.php` | POST | Login (superadmin: username; admin: username; karyawan: **no. telepon**) |
| `/api/me.php` | GET | Profil dari token |
| `/api/attendance.php` | GET/POST | Riwayat / catat presensi ponsel (GPS + selfie) |
| `/api/schedule.php` | GET | Jadwal saya |
| `/api/leave.php` | GET/POST | Pengajuan ijin/sakit/cuti/perubahan jadwal |
| `/api/approvals.php` | GET/POST | Approval pengajuan bawahan |
| `/api/rekap.php` | GET | Rekap kehadiran (admin/superadmin) |
| `/api/terminal.php` | POST | **Endpoint ESP32** (`{hwid, rfid}`) |
| `/api/logout.php` | POST | Cabut token |

Autentikasi: header `Authorization: Bearer <token>` (berlaku 30 hari).

---

## Terminal Presensi (ESP32)

Lihat `firmware/hadirku_terminal/hadirku_terminal.ino` + panduan lengkap di `firmware/README.md`.
- **Pinout tetap**: RC522 SS=GPIO5, RST=GPIO2, Buzzer=GPIO12, LED=GPIO13, BusyLED=GPIO14, LCD I2C 20x4 di 0x27.
- Atur **HWID** 4 digit hex (atau biarkan kosong → otomatis dari MAC chip).
- Pertama kali (WiFi kosong) ESP32 masuk mode **AP** `presensiterminal_<HWID>`
  (pass `presensi123`) — konfigurasi via `http://192.168.4.1` (SSID WiFi, URL server, HWID, nama terminal).
- Setelah tersimpan, ESP32 restart & konek ke WiFi, mengambil waktu **NTP** (WIB),
  lalu setiap tap RFID mengirim `HWID + RFID` ke `/api/terminal.php`.
- Admin mendaftarkan HWID tersebut ke group melalui menu **Terminal**.
- Library: MFRC522, LiquidCrystal I2C, ArduinoJson.

---

## PWA (Progressive Web App)

- Manifest: `assets/manifest.webmanifest` (nama, ikon 192/512, warna tema indigo).
- Service Worker: `sw.js` (cache static, network-first untuk halaman; API & selfie tidak di-cache).
- Instal di ponsel: buka aplikasi di Chrome → **Tambahkan ke layar utama**.

---

## Testing Manual (checklist)

1. **Superadmin**: login → buat group (upload logo) → buat admin group → lihat anggota & rekap → set kompresi selfie global.
2. **Admin**: login → daftarkan terminal (HWID) → set toleransi/mode/geofence → tambah shift + penugasan (individu/divisi) → tambah anggota (rfid1/rfid2, password) → ubah kartu (cek riwayat immutable) → set Fonnte + kirim pesan uji → rekap + cetak PDF (kop logo muncul).
3. **Karyawan**: login dengan no. telepon → lihat jadwal calendar → presensi ponsel (GPS dalam radius + selfie → masuk/pulang, status terlambat sesuai toleransi) → pengajuan ijin → login sebagai atasan (yang diset sebagai atasan) → approve/reject → cek WhatsApp notif masuk.
4. **Terminal ESP32**: konfigurasi WiFi via AP → daftarkan HWID → tap kartu terdaftar (LCD tampil nama + masuk/pulang, buzzer sesuai hasil) → tap kartu asing (3 beep, "Kartu tidak terdaftar").
5. **Immutable log**: hapus anggota yang pernah diubah kartunya → riwayat `card_changes` tetap ada; data kehadiran lama tidak berubah oleh perubahan kartu.

---

## Roadmap Pengerjaan

Lihat `progress.md` untuk status per batch.

| Batch | Isi | Status |
|-------|-----|--------|
| 1 | Fondasi & dokumentasi | ✅ |
| 2 | Core & auth (login 3 peran, dashboard) | ✅ |
| 3 | Modul Superadmin | ✅ |
| 4 | Admin: terminal, toleransi, mode presensi, geofence, data group | ✅ |
| 5 | Admin: jadwal/shift, CRUD anggota, perubahan kartu, Fonnte | ✅ |
| 6 | Admin: rekap & cetak PDF, notif WhatsApp | ✅ |
| 7 | Dashboard Karyawan (PWA) | ✅ |
| 8 | API endpoint | ✅ |
| 9 | Firmware ESP32 | ✅ |
| 10 | PWA (service worker, ikon), testing, finalisasi | ✅ |

---

© HadirQu — Sistem Presensi Multi-Group.
