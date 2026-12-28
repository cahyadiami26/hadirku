# Install domPDF secara Manual (tanpa Composer)

HadirQu mencetak laporan PDF menggunakan domPDF. Halaman `admin/print.php`
memiliki **fallback cetak browser** (dialog Cetak → Simpan sebagai PDF), jadi
tombol Cetak tetap berfungsi bahkan bila domPDF belum terpasang — namun untuk
PDF otomatis, ikuti langkah berikut.

## Cara A (unduh rilis resmi — PALING DISARANKAN)

1. Buka https://github.com/dompdf/dompdf/releases
2. Pilih versi sesuai PHP server Anda:
   - PHP 7.1 – 8.0 → **dompdf 2.0.x** (contoh `dompdf_2.0.4.zip`)
   - PHP 8.1+      → dompdf 3.x
3. Unduh file **release zip** (bukan "Source code zip"!) — nama seperti
   `dompdf_2.0.4.zip` dengan **asset zip di bawah tulisan release**.
   > ⚠️ "Source code (zip)" TIDAK menyertakan folder `vendor/` → muncul
   > error `Class "Dompdf\Dompdf" not found`.
4. Ekstrak hingga terbentuk struktur (autoload.inc.php **langsung** di
   dalam `lib/dompdf/`):
   ```
   lib/dompdf/
     autoload.inc.php   ← wajib ada
     src/
     lib/  (termasuk lib/fonts/)
     vendor/  (termasuk vendor/autoload.php)
     dompdf_config.inc.php (opsional)
   ```
   Jika hasil ekstrak justru membuat `lib/dompdf/dompdf-2.0.x/…`, pindahkan
   seluruh isi folder dalamnya naik satu level ke `lib/dompdf/`.
5. Pastikan permission folder berikut writable (755/765):
   - `lib/dompdf/lib/fonts/` (cache font domPDF)
   - `uploads/dompdf_cache/` (cache alternatif yang dipakai HadirQu — dibuat otomatis)

## Cara B (clone via git)

```
cd lib
git clone --depth 1 --branch 2.0.4 https://github.com/dompdf/dompdf.git dompdf
cd dompdf && git submodule update --init --recursive
composer install   # hanya jika composer tersedia; bila tidak, pakai Cara A
```

## Verifikasi / Diagnosa

Buka di browser:

```
https://domain-anda/admin/print.php?debug=1
```

Halaman diagnosa menampilkan: versi PHP, ekstensi wajib (`dom`, `mbstring`),
path loader yang dicari (`autoload.inc.php` / `vendor/autoload.php`), dan
apakah class `Dompdf\Dompdf` berhasil dimuat — beserta isi folder bila gagal.

Ekstensi PHP wajib: `dom` (php-xml), `mbstring`; disarankan `gd`, `zip`.
