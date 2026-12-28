# HadirQu — REST API

**Base URL produksi:** `https://hardirqu.paduapps.web.id`

Contoh: `POST https://hardirqu.paduapps.web.id/api/login.php`

Semua endpoint mengembalikan JSON. Autentikasi memakai **Bearer token**:

```
Authorization: Bearer <token>
```

CORS terbuka (`Access-Control-Allow-Origin: *`) — aman karena API memakai token di
header Authorization, bukan cookie. Token didapat dari login (masa berlaku 30 hari),
dicabut otomatis saat logout.

---

## 1. Login — `POST /api/login.php`

Body (JSON):

```json
{ "login": "6281234567890", "password": "rahasia", "role": "member" }
```

| Peran | `login` | `role` |
|---|---|---|
| Superadmin | username | `superadmin` |
| Admin group | username | `admin` |
| Karyawan | **nomor telepon** | `member` |

`role` boleh dikosongkan (auto-deteksi). Response:

```json
{ "ok": true, "token": "…64 hex…", "expires_in": 2592000, "profile": { "role": "member", "name": "Budi", … } }
```

## 2. Profil — `GET /api/me.php`
Profil user dari token.

## 3. Kehadiran — `/api/attendance.php`
- `GET ?from=YYYY-MM-DD&to=YYYY-MM-DD` — riwayat presensi saya (member).
- `POST` — catat presensi ponsel: `{ "latitude": -5.397, "longitude": 105.266, "selfie": "data:image/jpeg;base64,…" }`
  - Validasi: mode presensi group, geofence, selfie (dikompresi server), status terlambat otomatis.
  - Error codes: `mode_disabled`, `complete`, `gps_missing`, `geofence_out`, `selfie_required`, `photo_invalid`.

## 4. Jadwal — `GET /api/schedule.php?from=&to=`
Kalender jadwal member (individu + divisi), plus `today`.

## 5. Pengajuan — `/api/leave.php`
- `GET` — pengajuan saya.
- `POST { type: ijin|sakit|cuti|perubahan_jadwal, start_date, end_date?, reason }`

## 6. Approval — `/api/approvals.php`
- `GET` — pending + riwayat pengajuan bawahan.
- `POST { id, action: approve|reject, response_note? }`

## 7. Terminal ESP32 — `POST /api/terminal.php`
Body: `{ "hwid": "A1B2", "rfid": "04A1B2C3D5" }` (JSON atau form-urlencoded).

| `result` | Arti |
|---|---|
| `ok` | presensi tercatat (`direction` in/out, `status` hadir/terlambat) |
| `complete` | hari itu sudah masuk + pulang |
| `unknown_card` | RFID tidak terdaftar di group terminal |
| `terminal_not_found` | HWID belum didaftarkan admin |
| `terminal_inactive` | terminal dinonaktifkan |

## 8. Rekap — `GET /api/rekap.php`
`?period=harian|mingguan|bulanan|custom&start=&end=&member_id=` (admin). Superadmin wajib `&group_id=`.

## 9. Logout — `POST /api/logout.php`
Mencabut token aktif.
