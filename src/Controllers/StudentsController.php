<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Tabular;
use App\Core\Upload;

/** Admission office: the authoritative list of admitted students and their university numbers. */
final class StudentsController extends Controller
{
    private const ALIASES = [
        'university_no'   => ['university_no', 'الرقم الجامعي', 'رقم القيد'],
        'full_name'       => ['full_name', 'name', 'الاسم', 'الاسم الرباعي'],
        'id_type'         => ['id_type', 'نوع الهوية'],
        'id_number'       => ['id_number', 'الرقم الوطني', 'رقم الهوية', 'رقم الجواز'],
        'department_code' => ['department_code', 'dept', 'رمز القسم'],
        'semester_no'     => ['semester_no', 'semester', 'الفصل', 'رقم الفصل'],
        'advisor'         => ['advisor', 'advisor_username', 'المشرف الأكاديمي'],
    ];

    public function index(): void
    {
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $where = '(s.university_no LIKE ? OR s.full_name LIKE ?)';
            $params = ['%' . $q . '%', '%' . $q . '%'];
        }
        $this->render('students/index', [
            'q' => $q,
            'students' => DB::all(
                "SELECT s.*, d.name_ar AS dept_ar, d.name_en AS dept_en, u.full_name AS advisor_name
                 FROM students s JOIN departments d ON d.id = s.department_id LEFT JOIN users u ON u.id = s.advisor_id
                 WHERE $where ORDER BY s.id DESC LIMIT 300",
                $params
            ),
            'departments' => DB::all('SELECT * FROM departments ORDER BY id'),
            'advisors' => DB::all("SELECT id, full_name FROM users WHERE role = 'advisor' AND is_active = 1 ORDER BY full_name"),
        ], t('nav.students'));
    }

    private function validRow(string $uni, string $name, string $idType, string $idNo, int $deptId, int $sem): ?string
    {
        if (preg_match('/^[0-9A-Za-z\-\/]{3,30}$/', $uni) !== 1) {
            return 'students.err.uni';
        }
        if (mb_strlen($name) < 6 || mb_strlen($name) > 190) {
            return 'students.err.name';
        }
        if (!in_array($idType, ['national', 'passport'], true) || preg_match('/^[0-9A-Za-z\-]{5,40}$/', $idNo) !== 1) {
            return 'students.err.id';
        }
        if (!DB::val('SELECT id FROM departments WHERE id = ?', [$deptId])) {
            return 'students.err.dept';
        }
        if ($sem < 1 || $sem > 12) {
            return 'students.err.semester';
        }
        return null;
    }

    public function create(): void
    {
        $uni = norm_digits($this->post('university_no'));
        $err = $this->validRow($uni, $this->post('full_name'), $this->post('id_type'), norm_digits($this->post('id_number')), $this->postInt('department_id'), $this->postInt('semester_no'));
        if (!$err && DB::val('SELECT id FROM students WHERE university_no = ?', [$uni])) {
            $err = 'students.err.exists';
        }
        if ($err) {
            $this->keepOld();
            flash('error', t($err));
            redirect('/students');
        }
        $advisor = $this->postInt('advisor_id') ?: null;
        $id = DB::insert('students', [
            'university_no' => $uni, 'full_name' => $this->post('full_name'), 'id_type' => $this->post('id_type'),
            'id_number' => strtoupper(norm_digits($this->post('id_number'))), 'department_id' => $this->postInt('department_id'),
            'semester_no' => $this->postInt('semester_no'), 'advisor_id' => $advisor, 'created_at' => now(),
        ]);
        Audit::log('student.create', 'student', $id, ['university_no' => $uni]);
        flash('success', t('students.created'));
        redirect('/students');
    }

    public function update(int $id): void
    {
        $s = DB::one('SELECT * FROM students WHERE id = ?', [$id]);
        $sem = $this->postInt('semester_no');
        $dept = $this->postInt('department_id');
        if (!$s || $sem < 1 || $sem > 12 || !DB::val('SELECT id FROM departments WHERE id = ?', [$dept])) {
            $this->abort(400);
        }
        $advisor = $this->postInt('advisor_id') ?: null;
        if ($advisor && !DB::val("SELECT id FROM users WHERE id = ? AND role = 'advisor'", [$advisor])) {
            $this->abort(400);
        }
        DB::update('students', ['semester_no' => $sem, 'department_id' => $dept, 'advisor_id' => $advisor], 'id = ?', [$id]);
        Audit::log('student.update', 'student', $id, ['semester_no' => $sem, 'department_id' => $dept, 'advisor_id' => $advisor]);
        flash('success', t('students.updated'));
        redirect('/students');
    }

    public function import(): void
    {
        try {
            $f = Upload::storeSheet($_FILES['file'] ?? [], 'imports');
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
            redirect('/students');
        }
        $path = Upload::dir('imports') . '/' . $f['stored_name'];
        try {
            $rows = Tabular::read($path, $f['ext']);
            $h = Tabular::header($rows, self::ALIASES, ['university_no', 'full_name', 'id_number', 'department_code', 'semester_no']);
            if ($h['missing']) {
                flash('error', t('grades.err.header', ['cols' => implode(', ', $h['missing'])]));
                redirect('/students');
            }
            $errors = [];
            $ok = [];
            $seen = [];
            foreach ($h['data'] as $i => $r) {
                if (Tabular::isBlank($r)) {
                    continue;
                }
                $line = $i + 2;
                $uni = Tabular::cell($r, $h['map'], 'university_no');
                $dept = DB::one('SELECT id FROM departments WHERE UPPER(code) = ?', [strtoupper(Tabular::cell($r, $h['map'], 'department_code'))]);
                $idType = strtolower(Tabular::cell($r, $h['map'], 'id_type')) ?: 'national';
                $idType = in_array($idType, ['passport', 'جواز', 'جواز سفر'], true) ? 'passport' : 'national';
                $name = trim((string) ($r[$h['map']['full_name']] ?? ''));
                $err = $this->validRow($uni, $name, $idType, Tabular::cell($r, $h['map'], 'id_number'), (int) ($dept['id'] ?? 0), (int) Tabular::cell($r, $h['map'], 'semester_no'));
                if (!$err && (isset($seen[$uni]) || DB::val('SELECT id FROM students WHERE university_no = ?', [$uni]))) {
                    $err = 'students.err.exists';
                }
                if ($err) {
                    $errors[] = t('grades.row', ['n' => $line]) . ': ' . t($err);
                    continue;
                }
                $seen[$uni] = true;
                $adv = Tabular::cell($r, $h['map'], 'advisor');
                $advId = $adv !== '' ? DB::val("SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND role = 'advisor'", [$adv]) : null;
                $ok[] = [
                    'university_no' => $uni, 'full_name' => $name, 'id_type' => $idType,
                    'id_number' => strtoupper(Tabular::cell($r, $h['map'], 'id_number')), 'department_id' => (int) $dept['id'],
                    'semester_no' => (int) Tabular::cell($r, $h['map'], 'semester_no'), 'advisor_id' => $advId ?: null, 'created_at' => now(),
                ];
            }
            if ($errors) {
                flash('error', t('students.import_rejected', ['n' => count($errors)]) . ' ' . implode(' | ', array_slice($errors, 0, 8)));
                redirect('/students');
            }
            DB::tx(static function () use ($ok): void {
                foreach ($ok as $row) {
                    DB::insert('students', $row);
                }
            });
            Audit::log('student.import', 'student', null, ['count' => count($ok)]);
            flash('success', t('students.imported', ['n' => count($ok)]));
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
        } finally {
            @unlink($path); // contains ID numbers: do not keep a copy
        }
        redirect('/students');
    }

    public function template(): void
    {
        $this->sheetDownload('students_template', [['university_no', 'full_name', 'id_type', 'id_number', 'department_code', 'semester_no', 'advisor']]);
    }
}
