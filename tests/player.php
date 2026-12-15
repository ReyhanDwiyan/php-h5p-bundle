<?php

require __DIR__ . '/../src/Player.php';

$player = new PhpH5PBundle\Player();
$html = $player->render('/content/1', '/h5p-libraries', '/h5p-vendor');
if (!str_contains($html, '/h5p-vendor/main.bundle.js') || !str_contains($html, '"h5pJsonPath":"/content/1"')) {
    throw new RuntimeException('Konfigurasi player tidak cocok.');
}
try {
    $player->render('/content/1', '/h5p-libraries', 'javascript:alert(1)');
    throw new RuntimeException('URL tidak valid tidak ditolak.');
} catch (InvalidArgumentException $expected) {
}
echo "OK\n";
