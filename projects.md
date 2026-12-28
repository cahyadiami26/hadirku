# RANCANGAN PROYEK — HadirQu

**HadirQu** adalah aplikasi web PWA presensi (pencatatan kehadiran) multi-group /
multi-institusi, dibangun dengan **PHP native + MySQL**, dilengkapi laporan PDF
menggunakan **domPDF (install manual, tanpa composer)**, dan terminal presensi
fisik berbasis **ESP32 (ArduinoIDE)**.

---

## 1. Tujuan & Ruang Lingkup

- Sistem bersifat **multi-group / multi-institusi** (setiap group = 1 institusi/perusahaan).
- Tiga peran pengguna: **Superadmin**, **Admin Group**, **Karyawan**.
- Presensi dapat dilakukan lewat:
  - **Terminal RFID** (ESP32 + LCD 20x4 + WiFi).
  - **Ponsel** (GPS + Selfie) — PWA.
  - Keduanya secara bersamaan (diatur per group).
- Semua perubahan data kartu dicatat **immutable** (tidak mengubah data kehadiran).
- Setiap aktivitas tercatat di **activity log** (immutable).
- Tersedia **API endpoint** agar aplikasi Android dapat login & melakukan aksi.

---

## 2. Arsitektur Sistem

```
[ ESP32 Terminal ] --WiFi--> [ HadirQu Server (PHP) ] <---> [ MySQL ]
[ Ponsel PWA ]     --HTTPS--> [ API / Web UI ]         <---> [ domPDF (laporan) ]
[ Android App ]    --HTTPS--> [ API endpoint ]
```

- PHP native (tanpa framework). Routing sederhana per-file di dalam folder peran.
- Koneksi DB via `mysqli` (persistent helper di `config/database.php`).
- UI: HTML+CSS murni, responsif, *clean/elegant* (palet tenang, kartu, soft shadow).
- Auth: session PHP untuk Web UI; token (Bearer) untuk API.
- Selfie dikompresi di server sebelum disimpan (kualitas diatur superadmin).

---

## 3. Struktur Folder

```
hadirku/
├── index.php                 # Login portal (pilih peran)
├── config/
│   ├── config.php            # Konstanta & pengaturan global
│   └── database.php          # Koneksi MySQL (mysqli)
├── includes/
│   ├── functions.php         # Helper umum (sanitasi, tanggal, upload, log)
│   ├── auth.php              # Cek session/login per peran
│   ├── header.php            # Template header Web UI
│   ├── footer.php            # Template footer Web UI
│   └── activity_log.php      # Pencatatan log aktivitas immutable
├── assets/
│   ├── css/style.css         # Style global (clean/elegant)
│   ├── js/app.js             # JS umum (PWA, ajax, calendar)
│   ├── manifest.webmanifest  # PWA manifest
│   └── img/                  # ikon, logo default
├── lib/
│   └── dompdf/               # Library domPDF (diunduh manual, lihat README)
├── uploads/
│   ├── logos/                # Logo group (kop laporan)
│   └── selfies/              # Foto selfie presensi ponsel
├── database/
│   └── install.sql           # Skema database lengkap
├── superadmin/               # Modul superadmin
├── admin/                    # Modul admin group
├── karyawan/                 # Modul dashboard karyawan
├── api/                      # Endpoint API (JSON)
├── firmware/
│   └── presensi_terminal/    # Sketch ArduinoIDE ESP32
│       └── presensi_terminal.ino
├── projects.md               # Dokumen rancangan (file ini)
├── progress.md               # Catatan progres per batch
└── README.md                 # Panduan penggunaan
```

---

## 4. Model Data (Ringkas)

| Tabel | Fungsi |
|-------|--------|
| `superadmin` | Akun superadmin (1 atau lebih) |
| `groups` | Institusi/group (nama, alamat, telp, logo) |
| `group_settings` | Toleransi, mode presensi, geofence, token fonnte, kompresi selfie |
| `admins` | Admin milik sebuah group |
| `members` | Karyawan (nama, alamat, telp, email, jabatan, divisi, atasan, rfid1, rfid2, foto) |
| `terminals` | Terminal ESP32 (HWID, nama, lokasi, status) milik group |
| `schedules` | Template shift/jadwal kerja |
| `schedule_assignments` | Penugasan jadwal ke individu atau divisi |
| `attendance` | Log kehadiran (terminal/ponsel, in/out, lat/lng, foto, status) |
| `card_changes` | Riwayat perubahan kartu RFID (immutable) |
| `leave_requests` | Pengajuan ijin / perubahan jadwal (approval atasan) |
| `activity_log` | Log aktivitas sistem (immutable) |
| `api_tokens` | Token sesi API per user |

---

## 5. Peran & Hak Akses

### Superadmin
- CRUD data **group** (institusi).
- CRUD data **admin group**.
- Lihat data **anggota** group.
- **Rekap** data group.
- Seting **kompresi image selfie** (kualitas sebelum simpan).

### Admin Group
- CRUD / seting **terminal presensi** (daftarkan HWID).
- Seting **waktu toleransi keterlambatan** (lewati = mark "terlambat").
- Seting **presensi**: terminal | ponsel (GPS+selfie) | keduanya; mark jenis; seting **geofence GPS**.
- Seting **jadwal kerja / shift** (ke individu atau divisi), tampilan **calendar**.
- CRUD data **anggota/karyawan** (nama, alamat, telp, email, jabatan, divisi, atasan, rfid1, rfid2).
- Seting data **group** (nama, alamat, telp, logo) → jadi kop laporan.
- CRUD **perubahan data kartu** anggota.
- Seting **WhatsApp notif** via **Fonnte**.
- **Rekap** kehadiran (harian/mingguan/bulanan/custom).
- **Cetak** kehadiran (per anggota/keseluruhan, periode harian/mingguan/bulanan/custom).

### Karyawan (PWA / Android)
- Lihat **data kehadiran** sendiri.
- Lihat **jadwal kerja** (calendar).
- **Catat presensi** (jika diizinkan via ponsel).
- **Mengajukan ijin / perubahan jadwal** → persetujuan atasan langsung.
- **Menerima/menolak** ijin / perubahan jadwal bawahan (jika ia jadi atasan).

---

## 6. Terminal Presensi (ESP32)

- Konek WiFi. Jika SSID/Password kosong → mode **AP** (`presensiterminal_<HWID>`),
  tampilkan IP/SSID/Password di LCD, dan hidangkan halaman web untuk seting WiFi.
  Simpan ke EEPROM/littleFS, restart, konek ke WiFi baru.
- Ambil waktu dari **NTP**.
- Tap RFID → baca UID → kirim **HWID + RFID** ke server.
- Server cocokkan HWID → group, cek RFID ada di group, simpan kehadiran.
- Server **reply** → tampilkan hasil di LCD.
- LCD 20 kolom × 4 baris (I2C 0x27).
- Pinout:
  ```cpp
  #define SS_PIN 5
  #define RST_PIN 2
  #define PIN_BUZZER 12
  const int ledPin = 13;
  const int busyledPin = 14;
  LiquidCrystal_I2C lcd(0x27, 20, 4);
  ```

---

## 7. API Endpoint (Ringkas)

Semua response JSON. Auth via header `Authorization: Bearer <token>`.

- `POST /api/login` — login superadmin/admin/karyawan → token.
- `POST /api/attendance/record` — catat presensi (terminal/ponsel).
- `GET  /api/attendance` — riwayat kehadiran.
- `GET  /api/schedule` — jadwal kerja.
- `POST /api/leave` — ajukan ijin/perubahan jadwal.
- `POST /api/leave/respond` — approve/reject (atasan).
- `GET  /api/members` — data anggota (admin).
- `GET  /api/rekap` — rekap kehadiran.

---

## 8. Jadwal Pengerjaan (Batch)

| Batch | Isi |
|-------|-----|
| **1** | Fondasi & dokumentasi: projects.md, progress.md, README awal, skema DB, config, includes, CSS dasar. ✅ |
| **2** | Core: koneksi DB, auth (login/logout 3 peran), layout Web UI, helper, activity_log. |
| **3** | Modul Superadmin: CRUD group, CRUD admin group, lihat anggota, rekap, seting kompresi selfie. |
| **4** | Modul Admin Group bagian 1: seting terminal, toleransi, mode presensi + geofence, seting data group/logo. |
| **5** | Modul Admin Group bagian 2: jadwal/shift (calendar), CRUD anggota, CRUD perubahan kartu, seting Fonnte. |
| **6** | Modul Admin Group bagian 3: rekap & cetak PDF (domPDF), WhatsApp notif. |
| **7** | Dashboard Karyawan (PWA): kehadiran, jadwal calendar, catat presensi, ijin/approval. |
| **8** | API endpoint lengkap (login + aksi). |
| **9** | Firmware ESP32 (ArduinoIDE): AP mode, NTP, RFID, kirim ke server. |
| **10** | Penyempurnaan: PWA manifest/service worker, testing, finalisasi README. |
