# Install domPDF secara Manual (tanpa Composer)

HadirQu mencetak laporan PDF menggunakan domPDF. Karena instalasi tanpa
Composer diminta, ikuti salah satu cara berikut.

## Cara A (unduh rilis, paling mudah)

1. Buka https://github.com/dompdf/dompdf/releases
2. Unduh `dompdf-x.y.z.zip` (v2.x direkomendasikan).
3. Ekstrak ke folder ini sehingga terbentuk struktur:
   ```
   lib/dompdf/
     autoload.inc.php
     src/
     lib/
     ...
   ```
4. domPDF v2 butuh dependensi `php-font-lib` & `php-svg-lib`. Rilis zip resmi
   sudah menyertakannya. Jika tidak, letakkan di:
   ```
   lib/dompdf/lib/php-font-lib/
   lib/dompdf/lib/php-svg-lib/
   ```

## Cara B (clone via git)

```
cd lib
git clone --depth 1 https://github.com/dompdf/dompdf.git dompdf
cd dompdf && git submodule update --init --recursive
```

## Verifikasi

Pastikan ekstensi PHP berikut aktif: `dom` (php-xml), `mbstring`, `gd`,
`zip`, `curl`. Tes dengan:

```php
require_once __DIR__ . '/lib/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
$dompdf = new Dompdf();
$dompdf->loadHtml('<h1>Test</h1>');
$dompdf->render();
$dompdf->stream('test.pdf');
```

> Catatan: File ini & struktur final disempurnakan pada batch implementasi
> fitur Cetak PDF (Batch 6).
