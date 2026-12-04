<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Services\Grading;

final class ResultsController extends Controller
{
    public function index(): void
    {
        $s = $this->student();
        $vis = "'" . implode("','", Grading::VISIBLE) . "'";
        $entries = DB::all(
            "SELECT g.*, c.code, c.name_ar, c.name_en, c.units, t.name_ar AS term_ar, t.name_en AS term_en, t.appeal_days, t.remote_appeals
             FROM grade_entries g JOIN courses c ON c.id = g.course_id JOIN terms t ON t.id = g.term_id
             WHERE g.student_id = ? AND g.status IN ($vis) ORDER BY g.term_id DESC, c.code, g.version DESC",
            [$s['id']]
        );
        $byId = [];
        foreach ($entries as $e) {
            $byId[(int) $e['id']] = $e;
        }
        $rows = [];
        foreach ($entries as $e) {
            if ($e['superseded_by'] !== null) {
                continue; // shown only as "previous score" of the entry that replaced it
            }
            $prev = $e['supersedes_id'] !== null ? ($byId[(int) $e['supersedes_id']] ?? null) : null;
            $appeal = DB::one(
                'SELECT a.* FROM appeals a JOIN grade_entries g ON g.id = a.entry_id WHERE g.student_id = ? AND g.course_id = ? AND g.term_id = ? ORDER BY a.id DESC LIMIT 1',
                [$s['id'], $e['course_id'], $e['term_id']]
            );
            $win = Grading::appealWindow($e, $e);
            $e['prev'] = $prev;
            $e['appeal'] = $appeal;
            $e['window'] = $win;
            $e['can_appeal'] = $win['open'] && !$appeal && !Grading::hasAppealFor($e);
            $rows[(string) $e['term_id']]['title'] = lname($e, 'term');
            $rows[(string) $e['term_id']]['items'][] = $e;
        }
        $this->render('results/index', ['groups' => $rows, 'pass' => Grading::passMark()], t('nav.results'));
    }

    public function appeal(int $entryId): void
    {
        $s = $this->student();
        $vis = "'" . implode("','", Grading::VISIBLE) . "'";
        $e = DB::one("SELECT g.*, t.appeal_days, t.remote_appeals FROM grade_entries g JOIN terms t ON t.id = g.term_id WHERE g.id = ? AND g.student_id = ? AND g.superseded_by IS NULL AND g.status IN ($vis)", [$entryId, $s['id']]);
        $e ?: $this->abort(404);
        $reason = mb_substr($this->post('reason'), 0, 1000);
        $method = $this->pick('method', ['onsite', 'remote']) ?? 'onsite';
        if ($method === 'remote' && !(int) $e['remote_appeals']) {
            $method = 'onsite';
        }
        if (!Grading::appealWindow($e, $e)['open']) {
            flash('error', t('results.window_closed'));
            redirect('/results');
        }
        if (Grading::hasAppealFor($e)) {
            flash('error', t('results.appeal_exists'));
            redirect('/results');
        }
        if (mb_strlen($reason) < 10) {
            flash('error', t('results.reason_short'));
            redirect('/results');
        }
        $id = DB::insert('appeals', ['entry_id' => $e['id'], 'student_id' => $s['id'], 'reason' => $reason, 'method' => $method, 'status' => 'submitted', 'created_at' => now()]);
        Audit::log('appeal.submit', 'appeal', $id, ['entry' => (int) $e['id'], 'method' => $method]);
        flash('success', t('results.appeal_sent'));
        redirect('/results');
    }
}
