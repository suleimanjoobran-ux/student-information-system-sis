<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    /** @var array<string,array<string,string>> */
    private static array $packs = [];

    public const SUPPORTED = ['ar', 'en'];

    public static function code(): string
    {
        $c = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? Env::get('APP_DEFAULT_LANG', 'ar');
        return in_array($c, self::SUPPORTED, true) ? $c : 'ar';
    }

    public static function dir(): string
    {
        return self::code() === 'ar' ? 'rtl' : 'ltr';
    }

    public static function set(string $code): void
    {
        if (in_array($code, self::SUPPORTED, true)) {
            $_SESSION['lang'] = $code;
            setcookie('lang', $code, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        }
    }

    public static function pack(string $code): array
    {
        return self::$packs[$code] ??= (require ROOT . '/lang/' . $code . '.php');
    }

    public static function t(string $key, array $params = []): string
    {
        $code = self::code();
        $text = self::pack($code)[$key] ?? self::pack($code === 'ar' ? 'en' : 'ar')[$key] ?? $key;
        foreach ($params as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }
        return $text;
    }
}
