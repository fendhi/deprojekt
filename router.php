<?php
declare(strict_types=1);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
if ($path === '/admin' || $path === '/admin/') {
    require __DIR__ . '/admin/index.php';
    return true;
}
if ($path === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    return true;
}
$_GET['path'] = trim((string) $path, '/');
require __DIR__ . '/index.php';
