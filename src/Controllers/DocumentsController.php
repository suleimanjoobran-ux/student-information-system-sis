<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Core\Upload;
use App\Services\DocumentService;

final class DocumentsController extends Controller
{
    public function index(): void
    {
        $s = $this->student();
        $this->render('docs/index', [
            's' => $s,
            'docs' => DocumentService::latest((int) $s['id']),
            'kinds' => DocumentService::KINDS,
            'pendingChange' => (int) DB::val("SELECT COUNT(*) FROM change_requests WHERE student_id = ? AND status = 'pending'", [$s['id']]) > 0,
        ], t('nav.documents'));
    }

    public function upload(): void
    {
        $s = $this->student();
        $kind = $this->pick('kind', DocumentService::KINDS);
        if ($kind === null) {
            $this->abort(400);
        }
        if ((int) $s['docs_locked'] === 1) {
            flash('error', t('docs.locked'));
            redirect('/documents');
        }
        try {
            $f = Upload::storeDocument($_FILES['file'] ?? [], 'uploads', $kind === 'photo');
        } catch (\InvalidArgumentException $e) {
            flash('error', t($e->getMessage()));
            redirect('/documents');
        }
        $origin = $s['cert_origin'];
        if ($kind === 'secondary_cert') {
            $origin = $this->pick('cert_origin', ['local', 'foreign']) ?? 'local';
        }
        DB::tx(function () use ($s, $kind, $f, $origin): void {
            DB::exec("UPDATE documents SET status = 'superseded' WHERE student_id = ? AND kind = ? AND status <> 'superseded'", [$s['id'], $kind]);
            $id = DB::insert('documents', [
                'student_id' => $s['id'], 'kind' => $kind, 'stored_name' => $f['stored_name'], 'original_name' => $f['original_name'],
                'mime' => $f['mime'], 'size' => $f['size'], 'status' => 'pending', 'created_at' => now(),
            ]);
            if ($kind === 'secondary_cert') {
                $reset = $origin !== $s['cert_origin'] ? ['equivalence_confirmed' => 0, 'equivalence_by' => null, 'equivalence_at' => null] : [];
                DB::update('students', ['cert_origin' => $origin] + $reset, 'id = ?', [$s['id']]);
            }
            DocumentService::recompute((int) $s['id']);
            Audit::log('doc.upload', 'document', $id, ['kind' => $kind]);
        });
        flash('success', t('docs.uploaded'));
        redirect('/documents');
    }

    public function changeRequest(): void
    {
        $s = $this->student();
        $note = mb_substr($this->post('note'), 0, 1000);
        if ((int) $s['docs_locked'] !== 1 || mb_strlen($note) < 10) {
            flash('error', t('docs.change_invalid'));
            redirect('/documents');
        }
        if ((int) DB::val("SELECT COUNT(*) FROM change_requests WHERE student_id = ? AND status = 'pending'", [$s['id']]) > 0) {
            flash('error', t('docs.change_exists'));
            redirect('/documents');
        }
        $id = DB::insert('change_requests', ['student_id' => $s['id'], 'note' => $note, 'status' => 'pending', 'created_at' => now()]);
        Audit::log('doc.change_request', 'student', (int) $s['id'], ['request' => $id]);
        flash('success', t('docs.change_sent'));
        redirect('/documents');
    }

    public function file(int $id): void
    {
        $d = DB::one('SELECT d.*, s.user_id FROM documents d JOIN students s ON s.id = d.student_id WHERE d.id = ?', [$id]);
        if (!$d) {
            $this->abort(404);
        }
        $u = $this->user();
        $owner = $u['role'] === 'student' && (int) $d['user_id'] === (int) $u['id'];
        if (!$owner && $u['role'] !== 'registrar') {
            $this->abort(403);
        }
        if (!$owner) {
            Audit::log('doc.view', 'document', $id, ['student' => (int) $d['student_id']]);
        }
        Upload::serve('uploads', $d['stored_name'], $d['mime'], $d['original_name']);
    }
}
