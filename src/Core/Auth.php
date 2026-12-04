<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public const MAX_FAILS = 5;
    public const WINDOW_MIN = 15;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['uid'] ?? null;
            if ($id) {
                $u = DB::one('SELECT * FROM users WHERE id = ? AND is_active = 1', [(int) $id]);
                self::$user = $u ?: null;
                if (!$u) {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
    }

    public static function tooManyFails(string $ident): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        return (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ident = ? AND created_at > ?', [$ident, $since]) >= self::MAX_FAILS;
    }

    public static function recordFail(string $ident): void
    {
        DB::insert('login_attempts', ['ident' => $ident, 'ip' => $_SERVER['REMOTE_ADDR'] ?? null, 'created_at' => now()]);
    }

    public static function clearFails(string $ident): void
    {
        DB::exec('DELETE FROM login_attempts WHERE ident = ?', [$ident]);
    }

    /** @return array{ok:bool,err:string} */
    public static function attempt(string $username, string $password): array
    {
        $username = trim(norm_digits($username));
        $ident = 'login:' . strtolower($username);
        $ipIdent = 'loginip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        // Per-account limit is strict (5); the per-IP limit is looser (30) because a campus often shares one public IP.
        if (self::throttled($ident, self::MAX_FAILS) || self::throttled($ipIdent, 30)) {
            return ['ok' => false, 'err' => 'auth.locked'];
        }
        $u = DB::one('SELECT * FROM users WHERE LOWER(username) = LOWER(?)', [$username]);
        // Always run a hash check so timing does not reveal whether the user exists.
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $ok = password_verify($password, $hash) && $u && (int) $u['is_active'] === 1;
        if (!$ok) {
            self::recordFail($ident);
            self::recordFail($ipIdent);
            return ['ok' => false, 'err' => 'auth.invalid'];
        }
        self::clearFails($ident);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        DB::update('users', ['last_login' => now()], 'id = ?', [$u['id']]);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        self::refresh();
        Audit::log('auth.login', 'user', (int) $u['id']);
        return ['ok' => true, 'err' => ''];
    }

    public static function loginAs(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $userId;
        self::refresh();
    }

    public static function logout(): void
    {
        $uid = $_SESSION['uid'] ?? null;
        if ($uid) {
            Audit::log('auth.logout', 'user', (int) $uid);
        }
        $lang = $_SESSION['lang'] ?? null;
        $_SESSION = [];
        session_regenerate_id(true);
        if ($lang) {
            $_SESSION['lang'] = $lang;
        }
        self::refresh();
    }

    public static function strongEnough(string $pw): bool
    {
        return mb_strlen($pw) >= 8 && preg_match('/\pL/u', $pw) === 1 && preg_match('/\d/', $pw) === 1;
    }

    public static function throttled(string $ident, int $max): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MIN * 60);
        return (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ident = ? AND created_at > ?', [$ident, $since]) >= $max;
    }

    public static function recordAttempt(string $ident): void
    {
        self::recordFail($ident);
    }

    /** The students row of the signed-in student user. */
    public static function student(): ?array
    {
        $u = self::user();
        return $u ? DB::one('SELECT * FROM students WHERE user_id = ?', [$u['id']]) : null;
    }
}
