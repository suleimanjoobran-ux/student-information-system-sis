<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    public static function dispatch(): void
    {
        Session::start();
        Session::sendSecurityHeaders();

        try {
            self::handle();
        } catch (\Throwable $e) {
            @file_put_contents(
                ROOT . '/storage/logs/app.log',
                '[' . now() . '] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n",
                FILE_APPEND
            );
            if (Env::bool('APP_DEBUG')) {
                http_response_code(500);
                echo '<pre dir="ltr">' . e((string) $e) . '</pre>';
                return;
            }
            View::render('errors/error', ['code' => 500], t('err.500'), 500);
        }
    }

    private static function handle(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = '/' . trim($path, '/');

        $routes = require ROOT . '/src/routes.php';
        $pathMatched = false;
        foreach ($routes as [$m, $pattern, $handler, $roles]) {
            $regex = '#^' . preg_replace(['#\{id\}#', '#\{[a-z]+\}#'], ['(\d+)', '([A-Za-z0-9_-]+)'], $pattern) . '$#';
            if (!preg_match($regex, $path, $mm)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            array_shift($mm);
            self::run($handler, $roles, $mm, $method);
            return;
        }
        View::error($pathMatched ? 405 : 404);
    }

    private static function run(string $handler, array $roles, array $args, string $method): void
    {
        $user = Auth::user();

        if ($roles !== []) {
            if (!$user) {
                redirect('/login');
            }
            if ($roles !== ['*'] && !in_array($user['role'], $roles, true)) {
                Audit::log('access.denied', 'route', null, ['path' => $_SERVER['REQUEST_URI'] ?? '']);
                View::error(403);
            }
            // Forced steps before anything else.
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            $exempt = ['/logout', '/password', '/verify', '/verify/resend'];
            $uriRel = '/' . trim(substr((string) $uri, strlen(base_path())), '/');
            if (!in_array($uriRel, $exempt, true)) {
                if ((int) $user['must_change_password'] === 1) {
                    redirect('/password');
                }
                if ($user['role'] === 'student' && (int) $user['email_verified'] === 0) {
                    redirect('/verify');
                }
            }
        }

        if ($method === 'POST' && !Csrf::valid()) {
            View::error(419);
        }

        [$ctl, $action] = explode('@', $handler);
        $class = 'App\\Controllers\\' . $ctl . 'Controller';
        (new $class())->$action(...array_map('intval', array_filter($args, 'ctype_digit')), ...array_values(array_filter($args, static fn ($a) => !ctype_digit($a))));
    }
}
