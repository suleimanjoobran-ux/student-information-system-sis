<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;

/**
 * Appeal flow: student submits -> dean/council accept or reject -> academic affairs re-corrects
 * (creates a NEW grade version; the old one is kept) -> normal publish/verify/approve cycle -> appeal closed.
 */
final class AppealsController extends Controller
{
    public function index(): void
    {
        $u = $this->user();
        $scope = '1=1';
        $params = [];
        if ($u['role'] === 'dept_head') {
            $scope = 's.department_id = ?';
            $params = [$u['department_id']];
        }
        $rows = DB::all(
            "SELECT a.*, s.full_name, s.university_no, c.code, c.name_ar, c.name_en, g.score, g.version, t.name_ar AS term_ar, t.name_en AS term_en
             FROM appeals a JOIN students s ON s.id = a.student_id JOIN grade_entries g ON g.id = a.entry_id
             JOIN courses c ON c.id = g.course_id JOIN terms t ON t.id = g.term_id
             WHERE $scope ORDER BY a.id DESC LIMIT 200",
            $params
        );
        $this->render('appeals/index', ['rows' => $rows], t('nav.appeals'));
    }

    public function decide(int $id): void
    {
        $a = DB::one("SELECT * FROM appeals WHERE id = ? AND status = 'submitted'", [$id]) ?? $this->abort(404);
        $decision = $this->pick('decision', ['accept', 'reject']) ?? $this->abort(400);
        $note = mb_substr($this->post('note'), 0, 500);
        if ($decision === 'reject' && mb_strlen($note) < 3) {
            flash('error', t('review.reason_required'));
            redirect('/appeals');
        }
        DB::update('appeals', [
            'status' => $decision === 'accept' ? 'accepted' : 'rejected',
            'decided_by' => $this->user()['id'], 'decided_at' => now(), 'decision_note' => $note ?: null,
        ], 'id = ?', [$id]);
        Audit::log('appeal.' . $decision, 'appeal', $id);
        flash('success', t('review.saved'));
        redirect('/appeals');
    }

    public function correct(int $id): void
    {
        $a = DB::one("SELECT * FROM appeals WHERE id = ? AND status = 'accepted'", [$id]) ?? $this->abort(404);
        $outcome = $this->pick('outcome', ['changed', 'unchanged']) ?? $this->abort(400);
        $note = mb_substr($this->post('note'), 0, 500);
        if (mb_strlen($note) < 3) {
            flash('error', t('review.reason_required'));
            redirect('/appeals');
        }
        $u = $this->user();
        if ($outcome === 'unchanged') {
            DB::update('appeals', ['status' => 'closed_unchanged', 'handled_by' => $u['id'], 'handled_at' => now(), 'handled_note' => $note], 'id = ?', [$id]);
            Audit::log('appeal.recorrected_same', 'appeal', $id);
            flash('success', t('review.saved'));
            redirect('/appeals');
        }
        $raw = str_replace(',', '.', norm_digits($this->post('score')));
        if (preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1 || (float) $raw > 100) {
            flash('error', t('grades.err.score', ['v' => $raw]));
            redirect('/appeals');
        }
        $old = DB::one('SELECT * FROM grade_entries WHERE id = ?', [$a['entry_id']]) ?? $this->abort(404);
        DB::tx(function () use ($a, $old, $raw, $note, $u, $id): void {
            $bid = DB::insert('grade_batches', [
                'term_id' => $old['term_id'], 'kind' => 'correction', 'status' => 'uploaded', 'row_count' => 1,
                'uploaded_by' => $u['id'], 'created_at' => now(),
            ]);
            $eid = DB::insert('grade_entries', [
                'student_id' => $old['student_id'], 'course_id' => $old['course_id'], 'term_id' => $old['term_id'], 'batch_id' => $bid,
                'score' => round((float) $raw, 2), 'status' => 'uploaded', 'version' => (int) $old['version'] + 1,
                'supersedes_id' => $old['id'], 'reason' => $note, 'created_by' => $u['id'], 'created_at' => now(),
            ]);
            DB::update('appeals', ['status' => 'corrected', 'new_entry_id' => $eid, 'handled_by' => $u['id'], 'handled_at' => now(), 'handled_note' => $note], 'id = ?', [$id]);
            Audit::log('appeal.recorrected', 'appeal', $id, ['old_entry' => (int) $old['id'], 'new_entry' => $eid, 'batch' => $bid, 'old_score' => (float) $old['score'], 'new_score' => (float) $raw]);
        });
        flash('success', t('appeals.correction_created'));
        redirect('/appeals');
    }
}
