# PHP H5P Bundle

## Persyaratan dan pemasangan

Gunakan PHP 8.1 atau lebih baru dengan ekstensi JSON dan ZIP aktif. Periksa ekstensi dengan `php -m` dan lokasi konfigurasi dengan `php --ini`. Untuk integrasi ke proyek PHP lain, tambahkan repositori lokal berikut pada `composer.json` proyek, sesuaikan path, lalu jalankan `composer update local/php-h5p-bundle`:

```json
{
  "repositories": [{ "type": "path", "url": "../php-h5p-bundle" }],
  "require": { "local/php-h5p-bundle": "@dev" }
}
```

Pada contoh di bawah ini, muat autoloader Composer dan atur direktori library sesuai lokasi instalasi:

```php
<?php
require __DIR__ . '/vendor/autoload.php';
$librariesDir = __DIR__ . '/vendor/local/php-h5p-bundle/assets/h5p-libraries';
```

## Membaca paket

```php
$package = (new PhpH5PBundle\PackageInspector())->inspect(__DIR__ . '/contoh.h5p');
$manifest = $package['manifest'];
$content = $package['content'];
```

## Mencari dependensi

```php
$repository = new PhpH5PBundle\LibraryRepository($librariesDir);
$libraries = $repository->resolve([
    ['machineName' => 'H5P.TrueFalse', 'majorVersion' => 1, 'minorVersion' => 8],
]);
foreach ($libraries as $name => $metadata) {
    echo $name . PHP_EOL;
}
```

## Membuat paket

```php
$manifest = [
    'title' => 'Contoh',
    'language' => 'en',
    'mainLibrary' => 'H5P.Text',
    'embedTypes' => ['div'],
    'license' => 'U',
    'preloadedDependencies' => [
        ['machineName' => 'H5P.Text', 'majorVersion' => 1, 'minorVersion' => 1],
    ],
];
$content = ['text' => '<p>Contoh konten</p>'];
(new PhpH5PBundle\PackageExporter($librariesDir))->export(
    __DIR__ . '/contoh.h5p', $manifest, $content
);
```

File tujuan harus belum ada. Argumen keempat opsional menerima path direktori media untuk dimasukkan ke `content/`; `content.json` dibuat dari `$content`. Pemanggil harus menyiapkan manifest dan konten sesuai jenis H5P yang digunakan.

## Memvalidasi paket

```php
$result = (new PhpH5PBundle\PackageValidator($librariesDir))->validate(__DIR__ . '/contoh.h5p');
if (!$result['valid']) {
    foreach ($result['errors'] as $error) {
        echo $error . PHP_EOL;
    }
}
```

## Menampilkan player

Sajikan konten yang sudah diekstrak melalui web server, dengan `h5p.json` dan `content/content.json` di bawah URL konten. Sajikan juga folder `assets/h5p-libraries` dan `assets/h5p-vendor` di URL yang sesuai. Ketiganya harus berada pada origin yang sama.

```php
echo (new PhpH5PBundle\Player())->render(
    '/konten/contoh',
    '/h5p-libraries',
    '/h5p-vendor'
);
```

Argumen keempat opsional menentukan ID elemen yang unik. Player tidak mengekstrak paket atau menyediakan endpoint konten.

## Pengujian

Dari folder `php-h5p-bundle`, jalankan:

```powershell
php tests/library-repository.php
php tests/package-export.php
php tests/player.php
php -S 127.0.0.1:18765 -t .
```

Untuk uji browser, buka `http://127.0.0.1:18765/tests/browser/`, lalu hentikan server dengan `Ctrl+C`. Pengujian ekspor memerlukan ekstensi ZIP aktif. Jika DLL ZIP tersedia tetapi belum aktif, gunakan `php -d extension=zip tests/package-export.php` sesuai konfigurasi direktori ekstensi PHP.

## Rincian dan batasan

Fondasi paket PHP untuk proyek H5P. Folder `assets/h5p-libraries` berisi library H5P lokal dan `assets/h5p-vendor` berisi aset player dari proyek sumber.

`PhpH5PBundle\PackageInspector::inspect($path)` membaca `h5p.json` dan `content/content.json` dari berkas `.h5p`. Fungsi ini hanya memeriksa keberadaan dan sintaks JSON kedua berkas; ini bukan validasi penuh H5P. PHP 8.1+, ekstensi JSON dan ZIP diperlukan.

`PhpH5PBundle\LibraryRepository::resolve($dependencies)` mencari library lokal dan dependensi `preloadedDependencies` secara rekursif, dengan dependensi lebih dahulu dalam hasil. Konstruktor menerima path ke folder `assets/h5p-libraries`.

`PhpH5PBundle\PackageExporter` menerima path folder library pada konstruktor. Metode `export($destination, $manifest, $content, $contentDirectory = null)` membuat file `.h5p` baru berisi JSON, file media opsional, dan library yang diselesaikan dari `preloadedDependencies`. Manifest dan konten harus disiapkan oleh pemanggil. File tujuan tidak boleh sudah ada. Ekspor ini belum memvalidasi semantik atau menjamin seluruh dependensi yang dirujuk isi konten sudah tercantum dalam manifest.

`PhpH5PBundle\PackageValidator::validate($path)` memeriksa JSON, beberapa atribut manifest, keberadaan library utama dan metadata library untuk dependensi yang diselesaikan dari koleksi lokal. Hasilnya berupa `valid` dan `errors`. Ini bukan validasi penuh: isi file library, skema konten, dan dependensi yang hanya dirujuk di dalam konten tidak diperiksa.

`PhpH5PBundle\Player::render($contentUrl, $librariesUrl, $vendorUrl)` menghasilkan elemen HTML dan konfigurasi player. Aplikasi harus menyediakan URL publik untuk direktori konten yang berisi `h5p.json` dan `content/`, serta folder aset `h5p-libraries` dan `h5p-vendor`. URL harus berada pada origin yang sama. Metode ini tidak menyediakan endpoint atau mengekstrak paket.

Paket ini belum menyediakan validasi penuh, penyimpanan konten, sesi pratinjau, atau pencatatan nilai. Paket ini belum merupakan pengganti backend Lumi.
