<?php
declare(strict_types=1);

$root = getenv('RED_SHOP_ROOT') ?: dirname(__DIR__);
if (!is_file($root . '/storage.php')) {
    $root = dirname(__DIR__, 3) . '/.red-insumos';
}
require $root . '/storage.php';
