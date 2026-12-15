<?php

declare(strict_types=1);

namespace PhpH5PBundle;

use Throwable;
use ZipArchive;

final class PackageValidator
{
    public function __construct(private readonly string $librariesDirectory)
    {
    }

    public function validate(string $path): array
    {
        $errors = [];
        try {
            $package = (new PackageInspector())->inspect($path);
        } catch (Throwable $error) {
            return ['valid' => false, 'errors' => [$error->getMessage()]];
        }
        $manifest = $package['manifest'];
        if (!is_array($manifest) || array_is_list($manifest) || !is_array($package['content']) || ($package['content'] !== [] && array_is_list($package['content']))) {
            return ['valid' => false, 'errors' => ['Manifest dan konten harus berupa objek JSON.']];
        }
        foreach (['title', 'language', 'mainLibrary', 'license'] as $field) {
            if (!isset($manifest[$field]) || !is_string($manifest[$field]) || trim($manifest[$field]) === '') {
                $errors[] = "Properti $field harus berupa teks yang tidak kosong.";
            }
        }
        $dependencies = $manifest['preloadedDependencies'] ?? null;
        if (!is_array($dependencies) || !array_is_list($dependencies) || !$dependencies) {
            $errors[] = 'preloadedDependencies harus berupa daftar yang tidak kosong.';
        } else {
            $mainFound = false;
            foreach ($dependencies as $dependency) {
                if (!is_array($dependency)) {
                    $errors[] = 'Dependensi harus berupa objek.';
                    continue;
                }
                if (($dependency['machineName'] ?? null) === ($manifest['mainLibrary'] ?? null)) {
                    $mainFound = true;
                }
            }
            if (!$mainFound) {
                $errors[] = 'Main library tidak tercantum dalam preloadedDependencies.';
            }
            if (!$errors) {
                try {
                    $resolved = (new LibraryRepository($this->librariesDirectory))->resolve($dependencies);
                    $zip = new ZipArchive();
                    if ($zip->open($path) !== true) {
                        $errors[] = 'Paket tidak dapat dibuka.';
                    } else {
                        foreach (array_keys($resolved) as $library) {
                            if ($zip->locateName($library . '/library.json') === false) {
                                $errors[] = "Library tidak disertakan dalam paket: $library";
                            }
                        }
                        $zip->close();
                    }
                } catch (Throwable $error) {
                    $errors[] = $error->getMessage();
                }
            }
        }
        return ['valid' => !$errors, 'errors' => $errors];
    }
}
