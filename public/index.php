<?php
declare(strict_types=1);

// Front controller. Point your web server's document root at this /public folder.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// php -S built-in server: let real static files be served directly.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';
App\Core\Router::dispatch();
