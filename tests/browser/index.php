<?php
require __DIR__ . '/../../src/Player.php';
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Uji player H5P</title></head><body>
<h1>Uji player H5P</h1>
<?= (new PhpH5PBundle\Player())->render('/tests/browser/example', '/assets/h5p-libraries', '/assets/h5p-vendor') ?>
</body></html>
