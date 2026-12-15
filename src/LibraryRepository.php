<?php

declare(strict_types=1);

namespace PhpH5PBundle;

use RuntimeException;

final class LibraryRepository
{
    public function __construct(private readonly string $directory)
    {
    }

    public function resolve(array $dependencies): array
    {
        $resolved = [];
        $visiting = [];
        $visit = function (array $dependency) use (&$visit, &$resolved, &$visiting): void {
            $name = $dependency['machineName'] ?? null;
            $major = $dependency['majorVersion'] ?? null;
            $minor = $dependency['minorVersion'] ?? null;
            if (!is_string($name) || !preg_match('/^[A-Za-z0-9_.-]+$/D', $name) || !is_int($major) || !is_int($minor) || $major < 0 || $minor < 0) {
                throw new RuntimeException('Identitas library H5P tidak valid.');
            }
            $key = "$name-$major.$minor";
            if (isset($resolved[$key])) {
                return;
            }
            if (isset($visiting[$key])) {
                throw new RuntimeException("Dependensi melingkar: $key");
            }
            $path = $this->directory . DIRECTORY_SEPARATOR . $key . DIRECTORY_SEPARATOR . 'library.json';
            if (!is_file($path)) {
                throw new RuntimeException("Library tidak ditemukan: $key");
            }
            $library = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (($library['machineName'] ?? null) !== $name || ($library['majorVersion'] ?? null) !== $major || ($library['minorVersion'] ?? null) !== $minor) {
                throw new RuntimeException("Metadata library tidak cocok: $key");
            }
            $visiting[$key] = true;
            foreach ($library['preloadedDependencies'] ?? [] as $child) {
                $visit($child);
            }
            unset($visiting[$key]);
            $resolved[$key] = $library;
        };
        foreach ($dependencies as $dependency) {
            $visit($dependency);
        }
        return $resolved;
    }
}
