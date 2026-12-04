<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;

final class ReportsController extends Controller
{
    public function index(): void
    {
        $this->render('reports/index', ['terms' => DB::all('SELECT * FROM terms ORDER BY id DESC')], t('nav.reports'));
    }

    /** Approved (final) grades of a term as .xlsx / .csv. */
    public function gradesXlsx(): void
    {
        $term = DB::one('SELECT * FROM terms WHERE id = ?', [(int) ($_GET['term'] ?? 0)]) ?? $this->abort(404);
        $rows = DB::all(
            "SELECT s.university_no, s.full_name, c.code, c.name_ar, g.score, g.version, g.published_at
             FROM grade_entries g JOIN students s ON s.id = g.student_id JOIN courses c ON c.id = g.course_id
             WHERE g.term_id = ? AND g.status = 'final' AND g.superseded_by IS NULL ORDER BY s.university_no, c.code",
            [$term['id']]
        );
        $out = [[t('students.university_no'), t('students.full_name'), t('catalog.code'), t('catalog.name_ar'), t('results.score'), t('results.version'), t('results.published')]];
        foreach ($rows as $r) {
            $out[] = [$r['university_no'], $r['full_name'], $r['code'], $r['name_ar'], (float) $r['score'], (int) $r['version'], substr((string) $r['published_at'], 0, 10)];
        }
        Audit::log('report.grades_export', 'term', (int) $term['id'], ['rows' => count($rows)]);
        $this->sheetDownload('final_grades_' . preg_replace('/[^0-9A-Za-z-]/', '', $term['code']), $out);
    }
}
