<?php
declare(strict_types=1);

defined('ROOT') || define('ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require ROOT . '/src/helpers.php';

App\Core\Env::load(ROOT);
date_default_timezone_set(App\Core\Env::get('APP_TIMEZONE', 'Africa/Tripoli') ?? 'UTC');

if (App\Core\Env::bool('APP_DEBUG')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
