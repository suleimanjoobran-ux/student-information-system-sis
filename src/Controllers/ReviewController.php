<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Services\DocumentService;

/** Registrar: reviews student documents, confirms foreign-certificate equivalence, handles change requests. */
final class ReviewController extends Controller
{
    public function index(): void
    {
        $this->render('docs/review_index', [
            'pending' => DB::all("SELECT s.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM students s JOIN departments d ON d.id = s.department_id WHERE s.docs_status = 'pending' ORDER BY s.id"),
            'changes' => DB::all("SELECT c.*, s.full_name, s.university_no FROM change_requests c JOIN students s ON s.id = c.student_id WHERE c.status = 'pending' ORDER BY c.id"),
            'foreign' => DB::all("SELECT s.* FROM students s WHERE s.cert_origin = 'foreign' AND s.equivalence_confirmed = 0 AND s.docs_status = 'approved' ORDER BY s.id"),
        ], t('nav.review_docs'));
    }

    public function show(int $id): void
    {
        $s = DB::one('SELECT s.*, d.name_ar AS dept_ar, d.name_en AS dept_en FROM students s JOIN departments d ON d.id = s.department_id WHERE s.id = ?', [$id]);
        if (!$s) {
            $this->abort(404);
        }
        $this->render('docs/review_show', ['s' => $s, 'docs' => DocumentService::latest($id), 'kinds' => DocumentService::KINDS], $s['full_name']);
    }

    public function decide(int $docId): void
    {
        $doc = DB::one('SELECT * FROM documents WHERE id = ? AND status <> ?', [$docId, 'superseded']);
        $action = $this->pick('action', ['approve', 'reject']);
        if (!$doc || $action === null) {
            $this->abort(400);
        }
        $reason = mb_substr($this->post('reason'), 0, 500);
        if ($action === 'reject' && mb_strlen($reason) < 3) {
            flash('error', t('review.reason_required'));
            redirect('/review/documents/' . $doc['student_id']);
        }
        $u = $this->user();
        DB::tx(function () use ($doc, $action, $reason, $u): void {
            DB::update('documents', [
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'reason' => $action === 'reject' ? $reason : null,
                'reviewed_by' => $u['id'], 'reviewed_at' => now(),
            ], 'id = ?', [$doc['id']]);
            $st = DocumentService::recompute((int) $doc['student_id']);
            Audit::log('doc.' . $action, 'document', (int) $doc['id'], ['student' => (int) $doc['student_id'], 'docs_status' => $st]);
        });
        flash('success', t('review.saved'));
        redirect('/review/documents/' . $doc['student_id']);
    }

    public function equivalence(int $studentId): void
    {
        $s = DB::one('SELECT * FROM students WHERE id = ?', [$studentId]);
        if (!$s || $s['cert_origin'] !== 'foreign') {
            $this->abort(400);
        }
        $confirm = $this->post('confirm') === '1' ? 1 : 0;
        DB::update('students', [
            'equivalence_confirmed' => $confirm,
            'equivalence_by' => $confirm ? $this->user()['id'] : null,
            'equivalence_at' => $confirm ? now() : null,
        ], 'id = ?', [$studentId]);
        Audit::log($confirm ? 'doc.equivalence_confirmed' : 'doc.equivalence_revoked', 'student', $studentId);
        flash('success', t('review.saved'));
        redirect('/review/documents/' . $studentId);
    }

    public function changeDecide(int $id): void
    {
        $c = DB::one("SELECT * FROM change_requests WHERE id = ? AND status = 'pending'", [$id]);
        $action = $this->pick('action', ['approve', 'reject']);
        if (!$c || $action === null) {
            $this->abort(400);
        }
        DB::tx(function () use ($c, $action): void {
            DB::update('change_requests', ['status' => $action === 'approve' ? 'approved' : 'rejected', 'decided_by' => $this->user()['id'], 'decided_at' => now()], 'id = ?', [$c['id']]);
            if ($action === 'approve') {
                DB::update('students', ['docs_locked' => 0, 'docs_status' => 'incomplete'], 'id = ?', [$c['student_id']]);
            }
            Audit::log('doc.change_' . $action, 'student', (int) $c['student_id'], ['request' => (int) $c['id']]);
        });
        flash('success', t('review.saved'));
        redirect('/review/documents');
    }
}
