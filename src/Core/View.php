<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $title = '', int $status = 200): void
    {
        http_response_code($status);
        $file = ROOT . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if (($data['_bare'] ?? false) === true) {
            echo $content;
        } else {
            $pageTitle = $title;
            require ROOT . '/views/layout.php';
        }
        unset($_SESSION['old'], $_SESSION['flash']);
    }

    public static function error(int $code): never
    {
        self::render('errors/error', ['code' => $code], t('err.' . $code), $code);
        exit;
    }
}
