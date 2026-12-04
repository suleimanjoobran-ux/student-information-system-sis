<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Upload;

final class AdminController extends Controller
{
    private const STAFF_ROLES = ['admission', 'registrar', 'advisor', 'dept_head', 'academic_affairs', 'dean', 'council', 'it_admin'];

    public function audit(): void
    {
        $verify = isset($_GET['verify']) ? Audit::verify() : null;
        $rows = DB::all(
            'SELECT a.id, a.action, a.entity, a.entity_id, a.ip, a.created_at, u.username, u.role
             FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200'
        );
        $this->render('admin/audit', ['rows' => $rows, 'verify' => $verify], t('nav.audit'));
    }

    // ---------- IT admin: accounts only; no access to grades or student documents ----------

    public function users(): void
    {
        $this->render('admin/users', [
            'users' => DB::all("SELECT u.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.role <> 'student' ORDER BY u.id"),
            'departments' => DB::all('SELECT * FROM departments ORDER BY id'),
            'roles' => self::STAFF_ROLES,
        ], t('nav.users'));
    }

    private function tempPassword(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $p = '';
        for ($i = 0; $i < 12; $i++) {
            $p .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $p . random_int(10, 99); // guarantees at least one digit
    }

    public function userCreate(): void
    {
        $username = strtolower($this->post('username'));
        $role = $this->pick('role', self::STAFF_ROLES);
        $dept = $this->postInt('department_id') ?: null;
        $name = $this->post('full_name');
        if (preg_match('/^[a-z0-9._-]{3,40}$/', $username) !== 1 || !$role || mb_strlen($name) < 3 || mb_strlen($name) > 190) {
            flash('error', t('admin.err.user'));
            redirect('/admin/users');
        }
        if (in_array($role, ['dept_head'], true) && !$dept) {
            flash('error', t('admin.err.dept_needed'));
            redirect('/admin/users');
        }
        if (DB::val('SELECT id FROM users WHERE LOWER(username) = ?', [$username])) {
            flash('error', t('students.err.exists'));
            redirect('/admin/users');
        }
        $email = $this->post('email');
        $pw = $this->tempPassword();
        $id = DB::insert('users', [
            'username' => $username, 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role, 'full_name' => $name,
            'department_id' => $dept, 'is_active' => 1, 'email_verified' => 1, 'must_change_password' => 1, 'created_at' => now(),
        ]);
        Audit::log('user.create', 'user', $id, ['username' => $username, 'role' => $role]);
        flash('success', t('admin.user_created', ['user' => $username, 'pw' => $pw]));
        redirect('/admin/users');
    }

    public function userReset(int $id): void
    {
        $u = DB::one("SELECT * FROM users WHERE id = ? AND role <> 'student'", [$id]) ?? $this->abort(404);
        $pw = $this->tempPassword();
        DB::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1], 'id = ?', [$id]);
        Audit::log('user.reset_password', 'user', $id);
        flash('success', t('admin.user_created', ['user' => $u['username'], 'pw' => $pw]));
        redirect('/admin/users');
    }

    public function userToggle(int $id): void
    {
        $u = DB::one("SELECT * FROM users WHERE id = ? AND role <> 'student'", [$id]) ?? $this->abort(404);
        if ($id === (int) $this->user()['id']) {
            flash('error', t('admin.err.self'));
            redirect('/admin/users');
        }
        DB::update('users', ['is_active' => (int) $u['is_active'] ? 0 : 1], 'id = ?', [$id]);
        Audit::log('user.toggle', 'user', $id, ['active' => (int) $u['is_active'] ? 0 : 1]);
        flash('success', t('review.saved'));
        redirect('/admin/users');
    }

    public function health(): void
    {
        $checks = [
            ['PHP ' . PHP_VERSION, version_compare(PHP_VERSION, '8.1.0', '>=')],
            ['PDO driver: ' . DB::driver(), true],
            ['ext-zip (xlsx)', extension_loaded('zip')],
            ['ext-fileinfo', extension_loaded('fileinfo')],
            ['ext-mbstring', extension_loaded('mbstring')],
        ];
        foreach (['uploads', 'grade_files', 'plans', 'imports', 'logs', 'backups'] as $d) {
            $checks[] = ['storage/' . $d . ' writable', is_writable(Upload::dir($d))];
        }
        $checks[] = ['APP_DEBUG off', !\App\Core\Env::bool('APP_DEBUG')];
        $chain = Audit::verify();
        $this->render('admin/health', ['checks' => $checks, 'chain' => $chain], t('nav.health'));
    }
}
