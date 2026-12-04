<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class Grading
{
    /** Statuses a student is allowed to see. 'uploaded' (not yet reviewed) is never shown. */
    public const VISIBLE = ['provisional', 'verified', 'final'];

    public static function passMark(): float
    {
        return (float) cfg_int('PASS_MARK', 50);
    }

    /** Course ids the student has passed (approved FINAL grade only). @return array<int,int> */
    public static function passedCourses(int $studentId): array
    {
        $rows = DB::all(
            "SELECT DISTINCT course_id FROM grade_entries WHERE student_id = ? AND status = 'final' AND superseded_by IS NULL AND score >= ?",
            [$studentId, self::passMark()]
        );
        return array_map(static fn ($r) => (int) $r['course_id'], $rows);
    }

    /** Course ids failed and not passed since (FINAL grades only). @return array<int,int> */
    public static function failedCourses(int $studentId): array
    {
        $passed = self::passedCourses($studentId);
        $rows = DB::all(
            "SELECT DISTINCT course_id FROM grade_entries WHERE student_id = ? AND status = 'final' AND superseded_by IS NULL AND score < ?",
            [$studentId, self::passMark()]
        );
        $ids = array_map(static fn ($r) => (int) $r['course_id'], $rows);
        return array_values(array_diff($ids, $passed));
    }

    /** @return array{open:bool,ends:string,days_left:int} */
    public static function appealWindow(array $entry, array $term): array
    {
        if (empty($entry['published_at'])) {
            return ['open' => false, 'ends' => '', 'days_left' => 0];
        }
        $ends = strtotime($entry['published_at'] . ' +' . (int) $term['appeal_days'] . ' days');
        $left = (int) ceil(($ends - time()) / 86400);
        return ['open' => time() <= $ends, 'ends' => date('Y-m-d', $ends), 'days_left' => max(0, $left)];
    }

    /** One appeal per student/course/term, ever. */
    public static function hasAppealFor(array $entry): bool
    {
        return (int) DB::val(
            'SELECT COUNT(*) FROM appeals a JOIN grade_entries g ON g.id = a.entry_id
             WHERE g.student_id = ? AND g.course_id = ? AND g.term_id = ?',
            [$entry['student_id'], $entry['course_id'], $entry['term_id']]
        ) > 0;
    }
}
