<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Tabular;
use App\Core\Upload;

/** Terms, courses and study-plan files. Managed by the college administration (registrar / dean / council). */
final class CatalogController extends Controller
{
    private const ALIASES = [
        'code'            => ['code', 'course_code', 'رمز المادة', 'رمز المقرر'],
        'name_ar'         => ['name_ar', 'اسم المادة', 'الاسم بالعربية'],
        'name_en'         => ['name_en', 'course_name', 'الاسم بالإنجليزية'],
        'units'           => ['units', 'credits', 'الوحدات', 'عدد الوحدات'],
        'department_code' => ['department_code', 'dept', 'رمز القسم'],
        'semester_no'     => ['semester_no', 'semester', 'الفصل', 'رقم الفصل'],
    ];

    public function courses(): void
    {
        $dept = (int) ($_GET['dept'] ?? 0);
        $this->render('catalog/courses', [
            'courses' => DB::all(
                'SELECT c.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM courses c JOIN departments d ON d.id = c.department_id'
                . ($dept ? ' WHERE c.department_id = ?' : '') . ' ORDER BY c.department_id, c.semester_no, c.code',
                $dept ? [$dept] : []
            ),
            'departments' => DB::all('SELECT * FROM departments ORDER BY id'),
            'dept' => $dept,
        ], t('nav.catalog'));
    }

    private function courseError(string $code, string $ar, string $en, int $units, int $dept, int $sem): ?string
    {
        if (preg_match('/^[A-Za-z]{2,6}[0-9]{2,5}$/', $code) !== 1) {
            return 'catalog.err.code';
        }
        if (mb_strlen($ar) < 2 || mb_strlen($en) < 2 || mb_strlen($ar) > 190 || mb_strlen($en) > 190) {
            return 'catalog.err.name';
        }
        if ($units < 1 || $units > 10) {
            return 'catalog.err.units';
        }
        if (!DB::val('SELECT id FROM departments WHERE id = ?', [$dept])) {
            return 'students.err.dept';
        }
        if ($sem < 1 || $sem > 12) {
            return 'students.err.semester';
        }
        return null;
    }

    public function courseSave(): void
    {
        $code = strtoupper($this->post('code'));
        $dept = $this->postInt('department_id');
        $err = $this->courseError($code, $this->post('name_ar'), $this->post('name_en'), $this->postInt('units'), $dept, $this->postInt('semester_no'));
        if ($err) {
            flash('error', t($err));
            redirect('/catalog/courses');
        }
        $data = ['name_ar' => $this->post('name_ar'), 'name_en' => $this->post('name_en'), 'units' => $this->postInt('units'), 'department_id' => $dept, 'semester_no' => $this->postInt('semester_no')];
        $existing = DB::one('SELECT id FROM courses WHERE code = ?', [$code]);
        if ($existing) {
            DB::update('courses', $data, 'id = ?', [$existing['id']]);
            $id = (int) $existing['id'];
        } else {
            $id = DB::insert('courses', ['code' => $code] + $data);
        }
        Audit::log($existing ? 'course.update' : 'course.create', 'course', $id, ['code' => $code]);
        flash('success', t('catalog.saved'));
        redirect('/catalog/courses');
    }

    public function courseImport(): void
    {
        try {
            $f = Upload::storeSheet($_FILES['file'] ?? [], 'imports');
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
            redirect('/catalog/courses');
        }
        $path = Upload::dir('imports') . '/' . $f['stored_name'];
        try {
            $h = Tabular::header(Tabular::read($path, $f['ext']), self::ALIASES, ['code', 'name_ar', 'name_en', 'units', 'department_code', 'semester_no']);
            if ($h['missing']) {
                flash('error', t('grades.err.header', ['cols' => implode(', ', $h['missing'])]));
                redirect('/catalog/courses');
            }
            $errors = [];
            $ok = [];
            foreach ($h['data'] as $i => $r) {
                if (Tabular::isBlank($r)) {
                    continue;
                }
                $m = $h['map'];
                $code = strtoupper(Tabular::cell($r, $m, 'code'));
                $dept = DB::one('SELECT id FROM departments WHERE UPPER(code) = ?', [strtoupper(Tabular::cell($r, $m, 'department_code'))]);
                $ar = trim((string) ($r[$m['name_ar']] ?? ''));
                $en = trim((string) ($r[$m['name_en']] ?? ''));
                $err = $this->courseError($code, $ar, $en, (int) Tabular::cell($r, $m, 'units'), (int) ($dept['id'] ?? 0), (int) Tabular::cell($r, $m, 'semester_no'));
                if ($err) {
                    $errors[] = t('grades.row', ['n' => $i + 2]) . ': ' . t($err);
                    continue;
                }
                $ok[] = [$code, ['name_ar' => $ar, 'name_en' => $en, 'units' => (int) Tabular::cell($r, $m, 'units'), 'department_id' => (int) $dept['id'], 'semester_no' => (int) Tabular::cell($r, $m, 'semester_no')]];
            }
            if ($errors) {
                flash('error', t('students.import_rejected', ['n' => count($errors)]) . ' ' . implode(' | ', array_slice($errors, 0, 8)));
                redirect('/catalog/courses');
            }
            DB::tx(static function () use ($ok): void {
                foreach ($ok as [$code, $data]) {
                    $ex = DB::one('SELECT id FROM courses WHERE code = ?', [$code]);
                    $ex ? DB::update('courses', $data, 'id = ?', [$ex['id']]) : DB::insert('courses', ['code' => $code] + $data);
                }
            });
            Audit::log('course.import', 'course', null, ['count' => count($ok)]);
            flash('success', t('students.imported', ['n' => count($ok)]));
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
        } finally {
            @unlink($path);
        }
        redirect('/catalog/courses');
    }

    public function courseTemplate(): void
    {
        $this->sheetDownload('courses_template', [['code', 'name_ar', 'name_en', 'units', 'department_code', 'semester_no']]);
    }

    // ---------- terms ----------

    public function terms(): void
    {
        $this->render('catalog/terms', ['terms' => DB::all('SELECT * FROM terms ORDER BY id DESC')], t('catalog.terms'));
    }

    public function termSave(): void
    {
        $code = $this->post('code');
        $kind = $this->pick('kind', ['fall', 'spring']);
        $days = $this->postInt('appeal_days');
        if (preg_match('/^[0-9]{4}-[0-9]{4}-(F|S)$/', $code) !== 1 || !$kind || $days < 1 || $days > 60 || mb_strlen($this->post('name_ar')) < 3 || mb_strlen($this->post('name_en')) < 3) {
            flash('error', t('catalog.err.term'));
            redirect('/catalog/terms');
        }
        if (DB::val('SELECT id FROM terms WHERE code = ?', [$code])) {
            flash('error', t('students.err.exists'));
            redirect('/catalog/terms');
        }
        $id = DB::insert('terms', [
            'code' => $code, 'name_ar' => $this->post('name_ar'), 'name_en' => $this->post('name_en'), 'kind' => $kind,
            'appeal_days' => $days, 'remote_appeals' => $this->post('remote_appeals') === '1' ? 1 : 0,
        ]);
        Audit::log('term.create', 'term', $id, ['code' => $code]);
        flash('success', t('catalog.saved'));
        redirect('/catalog/terms');
    }

    public function termToggle(int $id): void
    {
        $field = $this->pick('field', ['is_active', 'registration_open', 'remote_appeals']);
        $term = DB::one('SELECT * FROM terms WHERE id = ?', [$id]);
        if (!$term || !$field) {
            $this->abort(400);
        }
        $new = (int) $term[$field] === 1 ? 0 : 1;
        DB::tx(function () use ($id, $field, $new): void {
            if ($field === 'is_active' && $new === 1) {
                DB::exec('UPDATE terms SET is_active = 0, registration_open = 0');
            }
            DB::update('terms', [$field => $new], 'id = ?', [$id]);
            Audit::log('term.toggle', 'term', $id, [$field => $new]);
        });
        flash('success', t('catalog.saved'));
        redirect('/catalog/terms');
    }

    // ---------- study plan files ----------

    public function plans(): void
    {
        $this->render('catalog/plans', [
            'plans' => DB::all('SELECT p.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM study_plans p JOIN departments d ON d.id = p.department_id ORDER BY p.id DESC'),
            'departments' => DB::all('SELECT * FROM departments ORDER BY id'),
        ], t('catalog.plans'));
    }

    public function planUpload(): void
    {
        $dept = $this->postInt('department_id');
        $title = mb_substr($this->post('title'), 0, 190);
        if (!DB::val('SELECT id FROM departments WHERE id = ?', [$dept]) || mb_strlen($title) < 3) {
            flash('error', t('catalog.err.plan'));
            redirect('/catalog/plans');
        }
        try {
            $f = Upload::storeDocument($_FILES['file'] ?? [], 'plans');
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
            redirect('/catalog/plans');
        }
        $id = DB::insert('study_plans', [
            'department_id' => $dept, 'title' => $title, 'stored_name' => $f['stored_name'], 'original_name' => $f['original_name'],
            'mime' => $f['mime'], 'uploaded_by' => $this->user()['id'], 'created_at' => now(),
        ]);
        Audit::log('plan.upload', 'plan', $id, ['department' => $dept]);
        flash('success', t('catalog.saved'));
        redirect('/catalog/plans');
    }

    public function planFile(int $id): void
    {
        $p = DB::one('SELECT * FROM study_plans WHERE id = ?', [$id]);
        $p ?: $this->abort(404);
        Upload::serve('plans', $p['stored_name'], $p['mime'], $p['original_name']);
    }
}
