# PROGRESS — HadirQu

Catatan progres pengerjaan per batch. Setiap batch dikerjakan lalu berhenti
menunggu konfirmasi.

---

## ✅ Batch 1 — Fondasi & Dokumentasi
- [x] `projects.md` — rancangan projek lengkap.
- [x] `progress.md` — file ini.
- [x] `README.md` — panduan penggunaan (awal).
- [x] `database/install.sql` — skema database multi-group lengkap.
- [x] `config/config.php` — konstanta & pengaturan global.
- [x] `config/database.php` — koneksi MySQL (mysqli).
- [x] `includes/functions.php` — helper umum.
- [x] `includes/auth.php` — cek session/login per peran.
- [x] `includes/header.php` / `footer.php` — template Web UI.
- [x] `includes/activity_log.php` — pencatatan log aktivitas immutable.
- [x] `assets/css/style.css` — style global clean/elegant.
- [x] Struktur folder dasar.

**Status:** Selesai. Menunggu konfirmasi untuk Batch 2.

---

## ✅ Batch 2 — Core & Auth
- [x] `index.php` — portal login (tab peran: Karyawan/Admin/Superadmin).
- [x] Proses login 3 peran (superadmin username, admin username, member nomor telepon + password).
- [x] `logout.php` — logout + log aktivitas.
- [x] `superadmin/index.php` — dashboard (statistik + aktivitas terbaru).
- [x] `admin/index.php` — dashboard (profil group + statistik + aksi cepat).
- [x] `karyawan/index.php` — dashboard (status presensi hari ini + jadwal + profil).
- [x] Middleware `require_role()` / `require_auth()` aktif via `includes/auth.php`.
- [x] `activity_log` dicatat pada login/logout.
- [x] **Penyesuaian skema** (`install.sql`): tambah `members.password` (login karyawan, bcrypt), ubah username `admins` jadi unik global agar login tak ambigu.

**Status:** Selesai. Menunggu konfirmasi untuk Batch 3.

---

## ✅ Batch 4 — Admin: Terminal, Toleransi, Mode Presensi, Geofence, Data Group
- [x] `admin/terminals.php` — CRUD terminal (HWID 4-hex unik, nama, lokasi, status).
- [x] `admin/settings.php` — seting data group (nama/alamat/telp/logo kop), toleransi keterlambatan, mode presensi (terminal/phone/both), geofence GPS (lat/lng/radius).
- [x] Pencatatan ke `activity_log` pada setiap perubahan.

**Status:** Selesai & di-push.

---

## ✅ Batch 5 — Admin: Jadwal/Shift, CRUD Anggota, Perubahan Kartu, Fonnte
- [x] `admin/members.php` — CRUD anggota (nama, alamat, telp, email, jabatan, divisi, atasan, rfid1/rfid2, password login).
- [x] `admin/schedules.php` — template shift (CRUD) + penugasan ke individu/divisi + **kalender** jadwal per anggota.
- [x] `admin/cards.php` — perubahan kartu (log `card_changes` immutable, update member, tidak ubah kehadiran).
- [x] `admin/notif.php` — seting WhatsApp Fonnte (token, nomor) + kirim pesan uji.
- [x] Nav admin diperbarui (WhatsApp).

**Status:** Selesai & di-push.

---

## ✅ Batch 6 — Admin: Rekap & Cetak PDF, Helper Notifikasi WhatsApp
- [x] `includes/rekap.php` — helper rekap (harian/mingguan/bulanan/custom, per anggota/keseluruhan).
- [x] `admin/rekap.php` — tabel rekap + detail presensi per anggota.
- [x] `admin/print.php` — cetak PDF via domPDF (kop logo group, periode, tabel rekap).
- [x] `includes/notif.php` — helper Fonnte (notify_group, notify_attendance, notify_leave_request, notify_leave_result).

**Status:** Selesai & di-push.

---

## ✅ Batch 7 — Karyawan PWA: Kehadiran, Jadwal, Presensi Ponsel, Pengajuan & Approval
- [x] `karyawan/attendance.php` — riwayat kehadiran + filter tanggal + link foto/GPS.
- [x] `karyawan/schedule.php` — kalender jadwal pribadi (individu + divisi).
- [x] `karyawan/presensi.php` — presensi ponsel: GPS (geofence check), selfie kamera depan, kompresi browser (canvas, kualitas = seting group), status terlambat vs jadwal + toleransi, arah masuk/pulang otomatis.
- [x] `karyawan/leave.php` — pengajuan ijin/sakit/cuti/perubahan jadwal + riwayat.
- [x] `karyawan/approvals.php` — approve/reject pengajuan bawahan (atasan_id) + catatan.
- [x] `functions.php` — tambah helper `set_flash()`/`get_flash()`; CSS approval & kamera.

**Status:** Selesai & di-push.

---

## ✅ Batch 8 — API Endpoint (login + aksi, untuk Android/PWA)
- [x] `api/_bootstrap.php` — JSON/CORS, token Bearer auth (`api_tokens`, expire 30 hari), issue token, profil.
- [x] `api/login.php` — login superadmin (username), admin (username), member (**telepon** + password).
- [x] `api/me.php` — profil; `api/logout.php` — cabut token.
- [x] `api/attendance.php` — GET riwayat / POST presensi ponsel (GPS + selfie base64).
- [x] `api/schedule.php`, `api/leave.php`, `api/approvals.php`, `api/rekap.php`.
- [x] `api/terminal.php` — **endpoint ESP32**: `{hwid, rfid}` → hasil LCD (`ok/complete/unknown_card/terminal_not_found/terminal_inactive`), heartbeat `last_seen`.
- [x] `includes/presence.php` — logika presensi terpusat (web PWA, API, ESP32 memakai fungsi sama); `karyawan/presensi.php` direfactor memakainya.
- [x] `api/API.md` — dokumentasi endpoint.

**Status:** Selesai & di-push.

---

## ✅ Batch 9 — Firmware ESP32 (ArduinoIDE)
- [x] `firmware/hadirku_terminal/hadirku_terminal.ino` — WiFi + **AP mode** (`presensiterminal_<HWID>`, portal konfigurasi 192.168.4.1 → NVS), NTP WIB, MFRC522 RFID, POST JSON `{hwid,rfid}` ke `/api/terminal.php`, LCD 20x4 (0x27), pinout sesuai spesifikasi (SS 5, RST 2, buzzer 12, led 13, busyled 14), pola buzzer sukses/terlambat/tak-terdaftar/gagal.
- [x] `firmware/README.md` — wiring, library (MFRC522, LiquidCrystal I2C, ArduinoJson), instalasi, registrasi HWID, alur tap.

**Status:** Selesai & di-push.

---

## ✅ Batch 10 — PWA & Finalisasi
- [x] `sw.js` (root) — service worker PWA: cache-first static, network-first halaman, API/uploads tidak di-cache; registrasi di `assets/js/app.js` (root app diderivasi dari URL manifest).
- [x] Ikon PWA 192 & 512 (`assets/img/`).
- [x] Dashboard karyawan: statistik approval bawahan menunggu (muncul bila saya atasan).
- [x] `api/_bootstrap.php` kini memuat activity_log + notif + presence (perbaikan dependensi).
- [x] README final: struktur, API, firmware, PWA, checklist testing manual, roadmap 10/10 ✅.

**Status:** Selesai & di-push. **Semua 10 batch selesai.**

---

## ✅ Pasca-batch — Dukungan Domain Produksi `https://hadirqu.paduapps.web.id`
- [x] `config/config.php` — `APP_URL` eksplisit ke domain produksi (BASE_URL selalu benar walau di balik proxy) + deteksi HTTPS proxy-safe (X-Forwarded-Proto/port 443) + `IS_HTTPS`.
- [x] `includes/auth.php` — cookie session `secure` (https), `httponly`, `samesite=Lax`.
- [x] **Perbaikan bug manifest PWA**: URL relatif manifest diselesaikan terhadap *lokasi manifest* (`/assets/…`) sehingga `start_url` & ikon salah arah → kini `../index.php`, `../assets/img/…`, plus `scope: "../"` & `id`. Install PWA di domain produksi kini valid.
- [x] `.htaccess` — MIME `manifest+json`, blokir akses langsung config/includes/database/lib, blok opsional force-HTTPS & redirect kanonik.
- [x] API (`api/API.md`) — base URL produksi terdokumentasi; CORS `*` (token-based, bukan cookie) sudah mendukung domain.
- [x] Firmware ESP32 — `defaultServerUrl = https://hadirqu.paduapps.web.id` + dukungan HTTPS (`setInsecure()` untuk koneksi TLS tanpa CA pinning).

**Status:** Selesai & di-push.

---

## ✅ Penambahan — Brand Logo (sidebar & login) + Perbaikan Burger Menu
- [x] `uploads/logos/logo_hadirqu.png` (konstanta `BRAND_LOGO_FILE` di `config/config.php`) dipakai sebagai **brand logo di sidebar** & **halaman login**; fallback otomatis ke teks "HQ" bila file tidak ada (class `has-img` → latar transparan, logo `object-fit: contain`).
- [x] **Bug burger diperbaiki**: inline `onclick` di tombol DAN listener `app.js` sama-sama men-toggle → saling meniadakan (menu tak berfungsi). Kini satu handler saja: ikon berubah `menu ⇄ close`, `aria-expanded` diupdate, **klik di luar sidebar menutup menu**, memilih item menu menutup (mobile), tombol punya `aria-controls`.

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Logo tidak muncul di PDF cetak (URL jadi `domain/home/asiaraya/...`)
- **Penyebab:** domPDF menganggap `src="realpath(...)"` (path absolut filesystem) sebagai URL relatif → di-resolve menjadi `https://domain/home/asiaraya/.../uploads/...` → 404 → kop tanpa logo.
- **Perbaikan:** logo untuk domPDF kini **disematkan sebagai data-URI base64** — di-resize ≤300px & re-encode ke PNG via GD (jpg/png/webp/gif semua aman); tanpa GD fallback sematkan bytes asli bila mime didukung. Jalur fallback cetak browser tetap memakai URL.

**Status:** Selesai & di-push.

---

## ✅ Penambahan — Logo Group di Dashboard & Kop Cetak
- [x] **Chip topbar** (semua halaman admin/karyawan): memakai **logo group** yang diupload di Seting Group (fallback: ikon domain bila belum ada).
- [x] **Dashboard admin → kartu Profil Group**: logo group ditampilkan di atas nama group.
- [x] **Kop laporan cetak** (`admin/print.php`): logo dari upload kini benar untuk kedua jalur — domPDF memakai path file lokal (chroot ROOT_PATH), **fallback cetak browser memakai URL** (sebelumnya `realpath()` → logo rusak di fallback).
- [x] Template kop memakai placeholder `<!--LOGO_CELL-->` + injeksi logo per target output.

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Tombol Cetak PDF tidak berfungsi (walau domPDF diletakkan)
- **Kegagalan umum yang kini ditangani** di `admin/print.php`:
  - hanya mengenal satu struktur folder domPDF → kini mendeteksi 3 kandidat loader (`autoload.inc.php`, `vendor/autoload.php`, `dompdf/autoload.inc.php`);
  - "Source code zip" (tanpa vendor) → `Class Dompdf not found` white screen → kini ditangkap try/catch + pesan jelas;
  - logo di luar chroot default domPDF & cache font tidak writable → kini `chroot=ROOT_PATH`, `fontDir/fontCache/tempDir` diarahkan ke `uploads/dompdf_cache` (dibuat otomatis);
  - PDF kini **stream inline** (tampil di tab, bukan paksa download).
- **Fallback garantifungsi:** bila domPDF gagal/tidak ada → halaman HTML siap-cetak A4 + dialog cetak browser (Simpan sebagai PDF) — tombol Cetak selalu berfungsi.
- **Diagnosa:** `admin/print.php?debug=1` menampilkan versi PHP, ekstensi (`dom`, `mbstring`), loader yang ditemukan, dan status class Dompdf.
- `lib/dompdf/INSTALL.md` diperbarui: wajib **release zip** (bukan source zip!), pencocokan versi domPDF ↔ PHP (2.x untuk PHP 7.1–8.0, 3.x untuk 8.1+), struktur folder, permission.

**Status:** Selesai & di-push.

---

## ✅ Restyle UI v2 — mengikuti referensi `code.html` (Material-style)
- [x] `assets/css/style.css` **ditulis ulang** dengan design tokens referensi: palet surface (#FCF8FF bg + ambient radial gradient, kartu putih border #C7C4D8), primary #3525CD / container #4F46E5, kontainer success/warning/info/error, radius 6–20px, font **Red Hat Text** (judul) + **Instrument Sans** (body) + **Red Hat Mono** (angka/jam). Semua class lama tetap didukung (card, stat, badge, btn, table.data, calendar, login, dll).
- [x] `includes/header.php` dirombak: **sidebar bergrup** (Ringkasan / Organisasi / Laporan & Integrasi — sesuai peran) dengan **ikon Material Symbols**, sidebar footer avatar inisial + peran + tombol logout; **topbar baru** (brand fingerprint HADIRQU, judul halaman, chip nama group + **jam WIB live**, avatar).
- [x] `assets/js/app.js` — jam WIB real-time (`.js-clock`, `.js-clock-time`, `.js-clock-date`).
- [x] **Dashboard admin** — hero banner "X dari Y anggota hadir hari ini" + jam besar + **3 gauge SVG** (Hadir %, Terminal aktif %, Kuota anggota).
- [x] Halaman login ikut mengikuti gaya baru (kartu putih, role-tabs pill, ambient gradient).

**Status:** Selesai & di-push.

---

## ✅ Penambahan — Kuota Maksimum Anggota per Group
- [x] Kolom baru `groups.max_members` (NULL = tak terbatas) di `install.sql` + `database/upgrade_2_max_members.sql` untuk DB yang sudah jalan.
- [x] **Superadmin → Data Group:** field "Maksimum Anggota" (kosong = tak terbatas, validasi ≥ 1) pada form tambah/edit; daftar group kini menampilkan kolom **Anggota / Maks** (badge merah "Penuh" saat kuota tercapai).
- [x] **Admin group:** dashboard menampilkan statistik `Anggota x / maks`; halaman Anggota menampilkan badge `x / maks` + peringatan saat penuh; **penambahan anggota ditolak** bila kuota habis (edit anggota tetap diizinkan).

**Status:** Selesai & di-push.

---

## ✅ Penambahan — Kalender Jadwal di Dashboard Admin & Anggota
- [x] `includes/calendar.php` (baru, dimuat bootstrap): `hq_calendar_events()` (ekspansi penugasan → tanggal per bulan; mode per-orang atau semua) & `hq_render_calendar()` (grid 7 kolom + chip `Shift · target`, per-orang tebal/garis bawah, highlight hari ini).
- [x] **Dashboard admin** — kartu "Kalender Jadwal" (semua bagian & per-orang) + navigasi bulan (‹ ›) via `?cy=&cm=`.
- [x] **Dashboard karyawan** — kartu "Kalender Jadwal Saya" (gabungan jadwal individu + divisi yang mengikat dia) + navigasi bulan.
- [x] Helper `nama_bulan_id()` — judul kalender berbahasa Indonesia; dipakai juga di halaman Jadwal admin & karyawan (konsisten).

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Master Divisi/Bagian + perbaikan jadwal & kalendar
- **Fitur baru: master Divisi/Bagian per group.**
  - Tabel baru `divisions` (unik per group) di `install.sql` + `database/upgrade_1_divisions.sql` untuk DB yang sudah jalan (sekalian seed otomatis dari nilai `members.divisi` yang ada).
  - Halaman baru `admin/divisions.php` (CRUD + jumlah anggota pemakai) & menu **Divisi** di sidebar admin.
- **Form anggota:** pilihan Divisi/Bagian kini **select box dari master divisi** (nilai lama yang belum ada di master tetap tampil sebagai "(lama)" agar data tidak hilang saat edit).
- **Form penugasan shift:** field divisi kini **select box dari master divisi** (divisi tervalidasi saat simpan).
- **Bug fatal diperbaiki:** `ArgumentCountError bind_param('iisi', 1, 2, 'Sales')` di kalendar `admin/schedules.php` (4 types, 3 variabel). Bug yang sama juga ada di `karyawan/schedule.php` — keduanya diperbaiki.
- **Kalendar jadwal admin ditingkatkan:** default menampilkan **semua bagian & per-orang** (chip berlabel shift · target; per-orang ditandai tebal+garis bawah), dengan **filter**: Semua / per Divisi / per Orang + navigasi bulan.

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Tambah/edit anggota gagal: FK constraint `fk_members_atasan` (fatal error)
- **Gejala:** fatal error `Cannot add or update a child row: a foreign key constraint fails … fk_members_atasan` saat menyimpan anggota (log error di produksi).
- **Penyebab:** `admin/members.php` mengirim `atasan_id = 0` ketika "— Tidak ada —" dipilih, padahal kolom `members.atasan_id` adalah FK ke `members(id)` yang hanya menerima nilai valid atau `NULL` — `0` bukan id yang ada.
- **Perbaikan:**
  - `0`/kosong kini dikonversi ke `NULL` (INSERT & kedua jalur UPDATE).
  - Validasi baru: atasan yang dipilih harus anggota group yang sama dan tidak boleh diri sendiri.
  - Audit kolom FK nullable lain (`schedule_assignments.member_id`, `attendance.terminal_id`) — sudah benar sejak awal.

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Simpan Geofence error "Nama group wajib diisi"
- **Penyebab:** `admin/settings.php` memiliki dua form (data group/mode presensi & geofence) yang sama-sama POST dengan tombol `name="save"`, sementara handler satu-satunya memvalidasi field `name` yang tidak ada di form geofence → selalu error.
- **Bug sekunder yang ikut diperbaiki:** form pertama (tanpa field geofence) sempat menimpa `geofence_lat/lng` menjadi 0 karena membaca field yang tidak dikirim.
- **Perbaikan:** handler dipisah — `save` (data group + toleransi + mode, hanya update kolom terkait) dan `save_geofence` (khusus geofence, tanpa validasi nama) + validasi lat/lng harus lengkap keduanya atau kosong keduanya.

**Status:** Selesai & di-push.

---

## 🔧 Hotfix — Login superadmin gagal
- **Penyebab:** seed hash bcrypt di `database/install.sql` (`$2y$10$92IXUNpkjO0r…`) ternyata hash dari password `'password'` (hash contoh yang umum di dokumentasi), **bukan** `'admin1234'` — diverifikasi secara komputasi (bcrypt).
- **Perbaikan:**
  - `database/install.sql` — seed diganti hash `admin1234` yang benar (`$2y$10$llTsq/UlG7GJNdPi/fUJjOo7rnhx4/csrM0VfBmsrvEo453b4rPv6`).
  - `database/fix_superadmin_password.sql` — UPDATE untuk database yang **sudah** di-import sebelumnya.
  - `README.md` — catatan perbaikan pada langkah instalasi.

**Status:** Selesai & di-push.
