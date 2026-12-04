<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Lang;
use App\Core\Mailer;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::user()) {
            redirect('/');
        }
        $this->render('auth/login', [], t('auth.login'));
    }

    public function login(): void
    {
        $username = $this->post('username');
        $r = Auth::attempt($username, (string) ($_POST['password'] ?? ''));
        if (!$r['ok']) {
            flash('error', t($r['err']));
            $_SESSION['old'] = ['username' => $username];
            redirect('/login');
        }
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }

    public function lang(string $code): void
    {
        Lang::set($code);
        $back = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url($back, PHP_URL_HOST);
        redirect($host && $host === ($_SERVER['HTTP_HOST'] ?? '') || ($host && str_starts_with($_SERVER['HTTP_HOST'] ?? '', (string) $host)) ? $back : '/');
    }

    // ---------- student self-activation ----------

    public function activateForm(): void
    {
        if (Auth::user()) {
            redirect('/');
        }
        $this->render('auth/activate', [], t('auth.activate'));
    }

    public function activate(): void
    {
        $ipIdent = 'activate:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (Auth::throttled($ipIdent, 10)) {
            flash('error', t('auth.locked'));
            redirect('/activate');
        }
        $uni = norm_digits($this->post('university_no'));
        $idNo = strtoupper(norm_digits($this->post('id_number')));
        $email = mb_strtolower($this->post('email'));
        $pw = (string) ($_POST['password'] ?? '');
        $this->keepOld();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', t('auth.email_invalid'));
            redirect('/activate');
        }
        if ($pw !== (string) ($_POST['password2'] ?? '')) {
            flash('error', t('auth.password_mismatch'));
            redirect('/activate');
        }
        if (!Auth::strongEnough($pw)) {
            flash('error', t('auth.password_weak'));
            redirect('/activate');
        }
        $s = DB::one('SELECT * FROM students WHERE university_no = ?', [$uni]);
        // One generic message for unknown number / wrong ID / already activated: no account enumeration.
        if (!$s || $s['user_id'] !== null || !hash_equals(strtoupper(norm_digits((string) $s['id_number'])), $idNo)) {
            Auth::recordAttempt($ipIdent);
            Audit::log('auth.activate_failed', 'student', null, ['university_no' => $uni], null);
            flash('error', t('auth.activate_mismatch'));
            redirect('/activate');
        }
        if (DB::val('SELECT id FROM users WHERE LOWER(username) = LOWER(?)', [$uni])) {
            flash('error', t('auth.activate_mismatch'));
            redirect('/activate');
        }
        $uid = DB::tx(static function () use ($s, $uni, $email, $pw): int {
            $uid = DB::insert('users', [
                'username' => $uni, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                'role' => 'student', 'full_name' => $s['full_name'], 'department_id' => $s['department_id'],
                'is_active' => 1, 'email_verified' => 0, 'created_at' => now(),
            ]);
            DB::update('students', ['user_id' => $uid], 'id = ?', [$s['id']]);
            return $uid;
        });
        Audit::log('auth.activated', 'student', (int) $s['id'], [], $uid);
        unset($_SESSION['old']);
        $this->sendCode($uid, $email);
        Auth::attempt($uni, $pw);
        redirect('/verify');
    }

    // ---------- e-mail verification ----------

    private function sendCode(int $uid, string $email): void
    {
        $code = (string) random_int(100000, 999999);
        DB::update('users', [
            'verify_code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'verify_expires' => date('Y-m-d H:i:s', time() + 900),
        ], 'id = ?', [$uid]);
        Mailer::send($email, t('mail.verify_subject'), t('mail.verify_body', ['code' => $code]));
    }

    public function verifyForm(): void
    {
        $u = $this->user();
        if ((int) $u['email_verified'] === 1) {
            redirect('/');
        }
        $this->render('auth/verify', ['email' => $u['email']], t('auth.verify'));
    }

    public function verify(): void
    {
        $u = $this->user();
        $ident = 'verify:' . $u['id'];
        if (Auth::throttled($ident, 5)) {
            flash('error', t('auth.locked'));
            redirect('/verify');
        }
        $code = norm_digits(preg_replace('/\s+/', '', $this->post('code')) ?? '');
        $ok = $u['verify_code_hash'] && $u['verify_expires'] >= now() && password_verify($code, $u['verify_code_hash']);
        if (!$ok) {
            Auth::recordAttempt($ident);
            flash('error', t('auth.verify_bad'));
            redirect('/verify');
        }
        DB::update('users', ['email_verified' => 1, 'verify_code_hash' => null, 'verify_expires' => null], 'id = ?', [$u['id']]);
        Audit::log('auth.email_verified', 'user', (int) $u['id']);
        flash('success', t('auth.verify_ok'));
        redirect('/');
    }

    public function verifyResend(): void
    {
        $u = $this->user();
        if (Auth::throttled('resend:' . $u['id'], 3)) {
            flash('error', t('auth.locked'));
            redirect('/verify');
        }
        Auth::recordAttempt('resend:' . $u['id']);
        $this->sendCode((int) $u['id'], (string) $u['email']);
        flash('success', t('auth.code_sent'));
        redirect('/verify');
    }

    // ---------- password change ----------

    public function passwordForm(): void
    {
        $this->render('auth/password', ['forced' => (int) $this->user()['must_change_password'] === 1], t('auth.change_password'));
    }

    public function password(): void
    {
        $u = $this->user();
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        if (!password_verify($cur, $u['password_hash'])) {
            flash('error', t('auth.current_wrong'));
            redirect('/password');
        }
        if ($new !== (string) ($_POST['password2'] ?? '')) {
            flash('error', t('auth.password_mismatch'));
            redirect('/password');
        }
        if (!Auth::strongEnough($new)) {
            flash('error', t('auth.password_weak'));
            redirect('/password');
        }
        DB::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0], 'id = ?', [$u['id']]);
        session_regenerate_id(true);
        Audit::log('auth.password_changed', 'user', (int) $u['id']);
        flash('success', t('auth.password_changed'));
        redirect('/');
    }
}
