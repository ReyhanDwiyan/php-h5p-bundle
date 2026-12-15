<?php

declare(strict_types=1);

namespace PhpH5PBundle;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class PackageExporter
{
    public function __construct(private readonly string $librariesDirectory)
    {
    }

    public function export(string $destination, array $manifest, array $content, ?string $contentDirectory = null): void
    {
        $dependencies = $manifest['preloadedDependencies'] ?? null;
        if (!is_array($dependencies) || !is_string($manifest['mainLibrary'] ?? null)) {
            throw new RuntimeException('Manifest harus memiliki mainLibrary dan preloadedDependencies.');
        }
        $libraries = (new LibraryRepository($this->librariesDirectory))->resolve($dependencies);
        $hasMain = false;
        foreach ($dependencies as $dependency) {
            if (($dependency['machineName'] ?? null) === $manifest['mainLibrary']) {
                $hasMain = true;
            }
        }
        if (!$hasMain) {
            throw new RuntimeException('Main library harus tercantum dalam preloadedDependencies.');
        }
        $manifestJson = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $contentJson = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (file_exists($destination)) {
            throw new RuntimeException('File tujuan sudah ada.');
        }
        $zip = new ZipArchive();
        if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Tidak dapat membuat paket H5P.');
        }
        try {
            if (!$zip->addFromString('h5p.json', $manifestJson) || !$zip->addFromString('content/content.json', $contentJson)) {
                throw new RuntimeException('Tidak dapat menulis metadata H5P.');
            }
            if ($contentDirectory !== null) {
                $this->addDirectory($zip, $contentDirectory, 'content', true);
            }
            foreach (array_keys($libraries) as $library) {
                $this->addDirectory($zip, $this->librariesDirectory . DIRECTORY_SEPARATOR . $library, $library, false);
            }
            if (!$zip->close()) {
                throw new RuntimeException('Tidak dapat menyelesaikan paket H5P.');
            }
        } catch (\Throwable $error) {
            $zip->close();
            if (is_file($destination)) {
                unlink($destination);
            }
            throw $error;
        }
    }

    private function addDirectory(ZipArchive $zip, string $directory, string $prefix, bool $skipContentJson): void
    {
        $root = realpath($directory);
        if ($root === false || !is_dir($root)) {
            throw new RuntimeException("Direktori tidak ditemukan: $directory");
        }
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isLink()) {
                throw new RuntimeException('Symbolic link tidak didukung dalam paket H5P.');
            }
            if (!$file->isFile()) {
                continue;
            }
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
            if ($skipContentJson && $relative === 'content.json') {
                continue;
            }
            if (!$zip->addFile($file->getPathname(), "$prefix/$relative")) {
                throw new RuntimeException("Tidak dapat menambahkan file: $relative");
            }
        }
    }
}
