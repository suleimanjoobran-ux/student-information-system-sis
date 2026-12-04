<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class RegistrationService
{
    public static function maxUnits(): int
    {
        return cfg_int('MAX_UNITS', 24);
    }

    public static function activeTerm(): ?array
    {
        return DB::one('SELECT * FROM terms WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
    }

    /** Whether the student's file allows course registration; returns an i18n key when blocked. */
    public static function blocker(array $student, ?array $term): ?string
    {
        if (!$term) {
            return 'reg.no_term';
        }
        if ((int) $term['registration_open'] !== 1) {
            return 'reg.closed';
        }
        if ($student['docs_status'] !== 'approved') {
            return 'reg.docs_needed';
        }
        if ($student['cert_origin'] === 'foreign' && (int) $student['equivalence_confirmed'] !== 1) {
            return 'reg.equivalence_needed';
        }
        return null;
    }

    /**
     * Courses the student may pick, grouped like the paper form:
     *  stage     = courses of the student's current semester
     *  carryover = courses failed earlier (final grades only)
     *  term      = courses of other earlier semesters offered in this term's season (fall=odd, spring=even)
     *
     * @return array{stage:array,carryover:array,term:array}
     */
    public static function options(array $student, array $term): array
    {
        $passed = Grading::passedCourses((int) $student['id']);
        $failed = Grading::failedCourses((int) $student['id']);
        $all = DB::all('SELECT * FROM courses WHERE department_id = ? ORDER BY semester_no, code', [$student['department_id']]);
        $parity = $term['kind'] === 'fall' ? 1 : 0;
        $out = ['stage' => [], 'carryover' => [], 'term' => []];
        foreach ($all as $c) {
            $cid = (int) $c['id'];
            if (in_array($cid, $passed, true)) {
                continue;
            }
            if ((int) $c['semester_no'] === (int) $student['semester_no']) {
                $out['stage'][] = $c;
            } elseif (in_array($cid, $failed, true)) {
                $out['carryover'][] = $c;
            } elseif ((int) $c['semester_no'] < (int) $student['semester_no'] && (int) $c['semester_no'] % 2 === $parity) {
                $out['term'][] = $c;
            }
        }
        return $out;
    }

    public static function attemptNo(int $studentId, int $courseId, int $regId): int
    {
        return 1 + (int) DB::val(
            "SELECT COUNT(*) FROM registration_lines l JOIN registrations r ON r.id = l.registration_id
             WHERE r.student_id = ? AND l.course_id = ? AND r.id <> ? AND r.status = 'approved'",
            [$studentId, $courseId, $regId]
        );
    }

    /** Header + lines of a registration for display or print. */
    public static function details(int $regId): ?array
    {
        $reg = DB::one(
            'SELECT r.*, t.name_ar AS term_ar, t.name_en AS term_en, t.code AS term_code
             FROM registrations r JOIN terms t ON t.id = r.term_id WHERE r.id = ?',
            [$regId]
        );
        if (!$reg) {
            return null;
        }
        $reg['student'] = DB::one(
            'SELECT s.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM students s JOIN departments d ON d.id = s.department_id WHERE s.id = ?',
            [$reg['student_id']]
        );
        $reg['lines'] = DB::all(
            'SELECT l.*, c.code, c.name_ar, c.name_en, c.units, c.semester_no FROM registration_lines l
             JOIN courses c ON c.id = l.course_id WHERE l.registration_id = ? ORDER BY l.category, c.code',
            [$regId]
        );
        foreach (['advisor' => 'advisor_by', 'head' => 'head_by', 'registrar' => 'registrar_by'] as $k => $col) {
            $reg[$k . '_name'] = $reg[$col] ? DB::val('SELECT full_name FROM users WHERE id = ?', [$reg[$col]]) : null;
        }
        return $reg;
    }
}
