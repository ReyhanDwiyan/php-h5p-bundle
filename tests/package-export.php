<?php

require __DIR__ . '/../src/LibraryRepository.php';
require __DIR__ . '/../src/PackageExporter.php';
require __DIR__ . '/../src/PackageInspector.php';
require __DIR__ . '/../src/PackageValidator.php';

$path = sys_get_temp_dir() . '/h5p-bundle-' . bin2hex(random_bytes(8)) . '.h5p';
$manifest = [
    'title' => 'Test',
    'language' => 'en',
    'mainLibrary' => 'H5P.Text',
    'embedTypes' => ['div'],
    'license' => 'U',
    'preloadedDependencies' => [['machineName' => 'H5P.Text', 'majorVersion' => 1, 'minorVersion' => 1]],
];
$content = ['text' => '<p>Test</p>'];
try {
    (new PhpH5PBundle\PackageExporter(__DIR__ . '/../assets/h5p-libraries'))->export($path, $manifest, $content);
    $result = (new PhpH5PBundle\PackageInspector())->inspect($path);
    if ($result['manifest'] !== $manifest || $result['content'] !== $content) {
        throw new RuntimeException('Isi paket tidak cocok.');
    }
    $validator = new PhpH5PBundle\PackageValidator(__DIR__ . '/../assets/h5p-libraries');
    if (!$validator->validate($path)['valid']) {
        throw new RuntimeException('Paket ekspor tidak lolos validasi dasar.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true || $zip->locateName('H5P.Text-1.1/library.json') === false) {
        throw new RuntimeException('Library utama tidak ada dalam paket.');
    }
    $zip->close();
    $zip->open($path);
    $zip->deleteName('H5P.Text-1.1/library.json');
    $zip->close();
    if ($validator->validate($path)['valid']) {
        throw new RuntimeException('Library yang hilang tidak terdeteksi.');
    }
    echo "OK\n";
} finally {
    if (is_file($path)) {
        unlink($path);
    }
}
