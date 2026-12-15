<?php

declare(strict_types=1);

namespace PhpH5PBundle;

use InvalidArgumentException;

final class Player
{
    public function render(string $contentUrl, string $librariesUrl, string $vendorUrl, string $elementId = 'h5p-player'): string
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $elementId)) {
            throw new InvalidArgumentException('ID elemen player tidak valid.');
        }
        foreach ([$contentUrl, $librariesUrl, $vendorUrl] as $url) {
            if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x20]/', $url) || str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
                throw new InvalidArgumentException('URL player harus berupa path relatif atau absolut pada origin yang sama.');
            }
        }
        $options = json_encode([
            'h5pJsonPath' => $contentUrl,
            'librariesPath' => $librariesUrl,
            'frameJs' => rtrim($vendorUrl, '/') . '/frame.bundle.js',
            'frameCss' => rtrim($vendorUrl, '/') . '/styles/h5p.css',
            'frame' => true,
            'fullScreen' => true,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $id = htmlspecialchars($elementId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $idJson = json_encode($elementId, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $script = htmlspecialchars(rtrim($vendorUrl, '/') . '/main.bundle.js', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<div id="' . $id . '"></div>' . "\n"
            . '<script src="' . $script . '"></script>' . "\n"
            . '<script>new H5PStandalone.H5P(document.getElementById(' . $idJson . '), ' . $options . ');</script>';
    }
}
