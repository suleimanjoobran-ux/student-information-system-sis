<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Tabular;

/**
 * Validates a grades sheet. All-or-nothing: a single error rejects the whole file,
 * so a half-imported file can never exist.
 */
final class GradeImport
{
    public const ALIASES = [
        'university_no' => ['university_no', 'student_no', 'الرقم الجامعي', 'رقم القيد'],
        'course_code'   => ['course_code', 'course', 'رمز المادة', 'رمز المقرر'],
        'score'         => ['score', 'grade', 'mark', 'الدرجة', 'المجموع'],
    ];

    /**
     * @return array{valid:array<int,array<string,mixed>>,errors:array<int,array{row:int,code:string,params:array<string,string>}>,rows:int}
     */
    public static function validate(string $path, string $ext, int $termId): array
    {
        $errors = [];
        $valid = [];
        $rows = Tabular::read($path, $ext);
        $h = Tabular::header($rows, self::ALIASES, ['university_no', 'course_code', 'score']);
        if ($h['missing']) {
            return ['valid' => [], 'rows' => 0, 'errors' => [['row' => 1, 'code' => 'grades.err.header', 'params' => ['cols' => implode(', ', $h['missing'])]]]];
        }
        $map = $h['map'];
        $seen = [];
        $count = 0;

        foreach ($h['data'] as $i => $row) {
            if (Tabular::isBlank($row)) {
                continue;
            }
            $line = $i + 2;
            $count++;
            $uni = Tabular::cell($row, $map, 'university_no');
            $code = strtoupper(Tabular::cell($row, $map, 'course_code'));
            $raw = str_replace(',', '.', Tabular::cell($row, $map, 'score'));

            $student = DB::one('SELECT id FROM students WHERE university_no = ?', [$uni]);
            $course = DB::one('SELECT id FROM courses WHERE UPPER(code) = ?', [$code]);
            if (!$student) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.student', 'params' => ['v' => $uni]];
                continue;
            }
            if (!$course) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.course', 'params' => ['v' => $code]];
                continue;
            }
            if ($raw === '' || !is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100 || preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.score', 'params' => ['v' => $raw]];
                continue;
            }
            $key = $student['id'] . ':' . $course['id'];
            if (isset($seen[$key])) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.dup', 'params' => ['v' => $uni . '/' . $code]];
                continue;
            }
            $seen[$key] = true;
            $registered = DB::val(
                "SELECT COUNT(*) FROM registration_lines l JOIN registrations r ON r.id = l.registration_id
                 WHERE r.student_id = ? AND r.term_id = ? AND r.status = 'approved' AND l.course_id = ?",
                [$student['id'], $termId, $course['id']]
            );
            if (!(int) $registered) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.unregistered', 'params' => ['v' => $uni . '/' . $code]];
                continue;
            }
            $exists = DB::val(
                'SELECT COUNT(*) FROM grade_entries WHERE student_id = ? AND course_id = ? AND term_id = ? AND superseded_by IS NULL AND status <> \'cancelled\'',
                [$student['id'], $course['id'], $termId]
            );
            if ((int) $exists) {
                $errors[] = ['row' => $line, 'code' => 'grades.err.exists', 'params' => ['v' => $uni . '/' . $code]];
                continue;
            }
            $valid[] = ['student_id' => (int) $student['id'], 'course_id' => (int) $course['id'], 'score' => round((float) $raw, 2)];
            if (count($errors) >= 200) {
                break;
            }
        }
        if ($count === 0 && !$errors) {
            $errors[] = ['row' => 1, 'code' => 'grades.err.empty', 'params' => []];
        }
        return ['valid' => $errors ? [] : $valid, 'errors' => $errors, 'rows' => $count];
    }
}
