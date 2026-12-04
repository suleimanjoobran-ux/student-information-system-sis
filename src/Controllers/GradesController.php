<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Upload;
use App\Services\GradeImport;

/**
 * Grade lifecycle:  uploaded -> provisional -> verified -> final   (or cancelled / rejected).
 *  - academic_affairs uploads; a DIFFERENT academic_affairs user publishes (separation of duties)
 *  - registrar verifies
 *  - dean / council approve (final)
 */
final class GradesController extends Controller
{
    public function index(): void
    {
        $this->render('grades/index', [
            'batches' => DB::all(
                'SELECT b.*, t.name_ar AS term_ar, t.name_en AS term_en, u.full_name AS uploader
                 FROM grade_batches b JOIN terms t ON t.id = b.term_id JOIN users u ON u.id = b.uploaded_by ORDER BY b.id DESC LIMIT 200'
            ),
            'terms' => DB::all('SELECT * FROM terms ORDER BY id DESC'),
        ], t('nav.grades'));
    }

    public function template(): void
    {
        $this->sheetDownload('grades_template', [['university_no', 'course_code', 'score']]);
    }

    public function upload(): void
    {
        $term = DB::one('SELECT * FROM terms WHERE id = ?', [$this->postInt('term_id')]);
        if (!$term) {
            $this->abort(400);
        }
        try {
            $f = Upload::storeSheet($_FILES['file'] ?? [], 'grade_files');
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
            redirect('/grades');
        }
        $path = Upload::dir('grade_files') . '/' . $f['stored_name'];
        try {
            $res = GradeImport::validate($path, $f['ext'], (int) $term['id']);
        } catch (\InvalidArgumentException $e) {
            $res = ['valid' => [], 'rows' => 0, 'errors' => [['row' => 1, 'code' => $e->getMessage(), 'params' => []]]];
        }
        $u = $this->user();
        $bid = DB::tx(function () use ($term, $f, $res, $u): int {
            $bid = DB::insert('grade_batches', [
                'term_id' => $term['id'], 'kind' => 'upload', 'status' => $res['errors'] ? 'rejected' : 'uploaded',
                'stored_name' => $f['stored_name'], 'original_name' => $f['original_name'], 'sha256' => $f['sha256'],
                'row_count' => $res['rows'], 'errors_json' => $res['errors'] ? json_encode($res['errors'], JSON_UNESCAPED_UNICODE) : null,
                'uploaded_by' => $u['id'], 'created_at' => now(),
            ]);
            foreach ($res['valid'] as $r) {
                DB::insert('grade_entries', [
                    'student_id' => $r['student_id'], 'course_id' => $r['course_id'], 'term_id' => $term['id'], 'batch_id' => $bid,
                    'score' => $r['score'], 'status' => 'uploaded', 'version' => 1, 'created_by' => $u['id'], 'created_at' => now(),
                ]);
            }
            Audit::log($res['errors'] ? 'grades.rejected' : 'grades.upload', 'batch', $bid, ['rows' => $res['rows'], 'sha256' => $f['sha256'], 'errors' => count($res['errors'])]);
            return $bid;
        });
        flash($res['errors'] ? 'error' : 'success', t($res['errors'] ? 'grades.rejected' : 'grades.uploaded'));
        redirect('/grades/' . $bid);
    }

    public function show(int $id): void
    {
        $b = DB::one('SELECT b.*, t.name_ar AS term_ar, t.name_en AS term_en, u.full_name AS uploader FROM grade_batches b JOIN terms t ON t.id = b.term_id JOIN users u ON u.id = b.uploaded_by WHERE b.id = ?', [$id]);
        $b ?: $this->abort(404);
        $entries = DB::all(
            'SELECT g.*, s.university_no, s.full_name, c.code, c.name_ar, c.name_en FROM grade_entries g
             JOIN students s ON s.id = g.student_id JOIN courses c ON c.id = g.course_id WHERE g.batch_id = ? ORDER BY s.university_no, c.code LIMIT 1000',
            [$id]
        );
        $this->render('grades/show', [
            'b' => $b, 'entries' => $entries,
            'errors' => $b['errors_json'] ? json_decode((string) $b['errors_json'], true) : [],
            'actions' => $this->actionsFor($b),
        ], t('grades.batch') . ' #' . $id);
    }

    /** Which lifecycle actions the signed-in user may take on this batch right now. */
    private function actionsFor(array $b): array
    {
        $u = $this->user();
        $a = [];
        if ($b['status'] === 'uploaded' && $u['role'] === 'academic_affairs') {
            $a[] = 'cancel';
            if ((int) $b['uploaded_by'] !== (int) $u['id']) {
                $a[] = 'publish';
            }
        }
        if ($b['status'] === 'provisional' && $u['role'] === 'registrar') {
            $a[] = 'verify';
        }
        if ($b['status'] === 'verified' && in_array($u['role'], ['dean', 'council'], true)) {
            $a[] = 'approve';
        }
        return $a;
    }

    public function advance(int $id): void
    {
        $b = DB::one('SELECT * FROM grade_batches WHERE id = ?', [$id]) ?? $this->abort(404);
        $action = $this->post('action');
        if (!in_array($action, $this->actionsFor($b), true)) {
            Audit::log('access.denied', 'batch', $id, ['action' => $action]);
            $this->abort(403);
        }
        $uid = (int) $this->user()['id'];
        DB::tx(function () use ($b, $action, $uid, $id): void {
            switch ($action) {
                case 'publish':
                    DB::update('grade_batches', ['status' => 'provisional', 'published_by' => $uid, 'published_at' => now()], 'id = ?', [$id]);
                    DB::update('grade_entries', ['status' => 'provisional', 'published_at' => now()], 'batch_id = ? AND status = ?', [$id, 'uploaded']);
                    if ($b['kind'] === 'correction') {
                        // The corrected entry now replaces the old one on the student's screen; the old one is kept as history.
                        foreach (DB::all('SELECT id, supersedes_id FROM grade_entries WHERE batch_id = ?', [$id]) as $e) {
                            DB::update('grade_entries', ['superseded_by' => $e['id']], 'id = ?', [$e['supersedes_id']]);
                        }
                    }
                    break;
                case 'verify':
                    DB::update('grade_batches', ['status' => 'verified', 'verified_by' => $uid, 'verified_at' => now()], 'id = ?', [$id]);
                    DB::update('grade_entries', ['status' => 'verified'], 'batch_id = ? AND status = ?', [$id, 'provisional']);
                    break;
                case 'approve':
                    DB::update('grade_batches', ['status' => 'final', 'approved_by' => $uid, 'approved_at' => now()], 'id = ?', [$id]);
                    DB::update('grade_entries', ['status' => 'final'], 'batch_id = ? AND status = ?', [$id, 'verified']);
                    if ($b['kind'] === 'correction') {
                        DB::exec("UPDATE appeals SET status = 'closed' WHERE status = 'corrected' AND new_entry_id IN (SELECT id FROM grade_entries WHERE batch_id = ?)", [$id]);
                    }
                    break;
                case 'cancel':
                    DB::update('grade_batches', ['status' => 'cancelled'], 'id = ?', [$id]);
                    DB::update('grade_entries', ['status' => 'cancelled'], 'batch_id = ? AND status = ?', [$id, 'uploaded']);
                    break;
            }
            Audit::log('grades.' . $action, 'batch', $id, ['kind' => $b['kind']]);
        });
        flash('success', t('grades.done.' . $action));
        redirect('/grades/' . $id);
    }

    public function file(int $id): void
    {
        $b = DB::one('SELECT * FROM grade_batches WHERE id = ? AND stored_name IS NOT NULL', [$id]) ?? $this->abort(404);
        Audit::log('grades.file_download', 'batch', $id);
        $ext = pathinfo((string) $b['stored_name'], PATHINFO_EXTENSION);
        Upload::serve('grade_files', $b['stored_name'], $ext === 'xlsx' ? 'application/octet-stream' : 'text/plain; charset=UTF-8', (string) $b['original_name'], false);
    }
}
