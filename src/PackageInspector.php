<?php

declare(strict_types=1);

namespace PhpH5PBundle;

use RuntimeException;
use ZipArchive;

final class PackageInspector
{
    public function inspect(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Tidak dapat membuka paket H5P.');
        }

        try {
            $manifest = $zip->getFromName('h5p.json');
            $content = $zip->getFromName('content/content.json');
            if ($manifest === false || $content === false) {
                throw new RuntimeException('Paket tidak memiliki h5p.json atau content/content.json.');
            }

            return [
                'manifest' => json_decode($manifest, true, 512, JSON_THROW_ON_ERROR),
                'content' => json_decode($content, true, 512, JSON_THROW_ON_ERROR),
            ];
        } finally {
            $zip->close();
        }
    }
}
