# Firmware Terminal Presensi RFID — ESP32 (HadirQu)

Firmware ArduinoIDE untuk terminal presensi RFID HadirQu.

## Hardware

| Komponen | Pin ESP32 |
|---|---|
| MFRC522 SS (SDA) | **GPIO 5** (`SS_PIN`) |
| MFRC522 RST | **GPIO 2** (`RST_PIN`) |
| Buzzer | **GPIO 12** (`PIN_BUZZER`) |
| LED hasil | **GPIO 13** (`ledPin`) |
| LED busy | **GPIO 14** (`busyledPin`) |
| LCD I2C 20x4 (0x27) | SDA **GPIO 21**, SCL **GPIO 22** |
| MFRC522 SCK/MISO/MOSI | GPIO 18 / 19 / 23 (VSPI default) |
| MFRC522 3.3V & GND | 3V3 & GND |

> Semua pin sudah **tetap** sesuai spesifikasi proyek — jangan diubah.

## Library (Library Manager ArduinoIDE)

1. **MFRC522** (GithubCommunity)
2. **LiquidCrystal I2C** (Frank de Brabander)
3. **ArduinoJson** (Benoit Blanchon)
4. Board: **ESP32** (Boards Manager → `esp32 by Espressif`), pilih model board Anda.

## Instalasi

1. Buka `firmware/hadirku_terminal/hadirku_terminal.ino` di ArduinoIDE.
2. (Opsional) isi `DEFAULT_WIFI_SSID`, `DEFAULT_WIFI_PASS`, dan `defaultServerUrl`
   di bagian `KONFIGURASI DEFAULT`. `defaultServerUrl` = alamat instalasi HadirQu,
   contoh `http://192.168.1.10/hadirku` (tanpa `/` di akhir).
3. Upload ke ESP32.

## Konfigurasi via Mode AP

Bila SSID kosong / WiFi gagal tersambung, terminal otomatis menjadi **Access Point**:

- SSID: `presensiterminal_<HWID>` (password: `presensi123`)
- Buka `http://192.168.4.1` → isi SSID/password WiFi, URL server, HWID (4 digit hex), nama terminal → **Simpan & Restart**.
- HWID juga bisa dibiarkan kosong → dibuat otomatis dari MAC chip (4 digit hex).

Setelah tersimpan, terminal restart dan menyambung ke WiFi Anda.

## Registrasi di Server

1. Login sebagai **Admin Group** → menu **Terminal Presensi** → **+ Terminal Baru**.
2. Isi **HWID** sama dengan yang ada di LCD terminal → Simpan.
3. Terminal siap: layar idle menampilkan jam (NTP WIB) + IP, dan siap menerima tap kartu.

## Alur Tap Kartu

1. Karyawan tap kartu RFID.
2. Terminal POST `{hwid, rfid}` ke `<server>/api/terminal.php`.
3. Server mencocokkan HWID → group, RFID → anggota, menentukan **masuk/pulang**
   dan status **hadir/terlambat** (sesuai jadwal + toleransi), lalu membalas JSON.
4. LCD menampilkan nama & hasil; buzzer:
   - **1 beep** = presensi tepat waktu
   - **2 beep** = terlambat / presensi lengkap
   - **3 beep pendek** = kartu tidak terdaftar
   - **beep panjang** = gagal koneksi / terminal tidak terdaftar
