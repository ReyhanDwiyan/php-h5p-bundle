<?php

require __DIR__ . '/../src/LibraryRepository.php';

$repository = new PhpH5PBundle\LibraryRepository(__DIR__ . '/../assets/h5p-libraries');
$libraries = $repository->resolve([
    ['machineName' => 'H5P.CoursePresentation', 'majorVersion' => 1, 'minorVersion' => 26],
]);
if (!isset($libraries['H5P.CoursePresentation-1.26'], $libraries['H5P.JoubelUI-1.3'])) {
    throw new RuntimeException('Dependensi Course Presentation tidak lengkap.');
}
echo "OK\n";
