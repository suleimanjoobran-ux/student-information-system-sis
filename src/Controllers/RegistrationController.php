<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\DB;
use App\Services\RegistrationService as Reg;

final class RegistrationController extends Controller
{
    private const EDITABLE = ['draft', 'returned'];

    public function form(): void
    {
        $s = $this->student();
        $term = Reg::activeTerm();
        $blocker = Reg::blocker($s, $term);
        $reg = $term ? DB::one('SELECT * FROM registrations WHERE student_id = ? AND term_id = ?', [$s['id'], $term['id']]) : null;
        if (!$reg && !$blocker) {
            $id = DB::insert('registrations', ['student_id' => $s['id'], 'term_id' => $term['id'], 'status' => 'draft', 'created_at' => now()]);
            $reg = DB::one('SELECT * FROM registrations WHERE id = ?', [$id]);
        }
        $details = $reg ? Reg::details((int) $reg['id']) : null;
        $selected = $details ? array_column($details['lines'], 'course_id') : [];
        $this->render('registration/form', [
            's' => $s, 'term' => $term, 'blocker' => $blocker, 'reg' => $details,
            'options' => ($term && !$blocker) ? Reg::options($s, $term) : ['stage' => [], 'carryover' => [], 'term' => []],
            'selected' => array_map('intval', $selected),
            'editable' => $reg && in_array($reg['status'], self::EDITABLE, true) && !$blocker,
            'max' => Reg::maxUnits(),
        ], t('nav.registration'));
    }

    public function save(): void
    {
        $s = $this->student();
        $term = Reg::activeTerm();
        $blocker = Reg::blocker($s, $term);
        $reg = $term ? DB::one('SELECT * FROM registrations WHERE student_id = ? AND term_id = ?', [$s['id'], $term['id']]) : null;
        if ($blocker || !$reg || !in_array($reg['status'], self::EDITABLE, true)) {
            flash('error', t($blocker ?? 'reg.locked'));
            redirect('/registration');
        }
        $picked = array_unique(array_map('intval', (array) ($_POST['courses'] ?? [])));
        $allowed = [];
        foreach (Reg::options($s, $term) as $cat => $list) {
            foreach ($list as $c) {
                $allowed[(int) $c['id']] = [$cat, $c];
            }
        }
        $units = 0;
        foreach ($picked as $cid) {
            if (!isset($allowed[$cid])) {
                $this->abort(400);
            }
            $units += (int) $allowed[$cid][1]['units'];
        }
        $submit = $this->post('action') === 'submit';
        if ($units > Reg::maxUnits()) {
            flash('error', t('reg.too_many_units', ['max' => Reg::maxUnits()]));
            redirect('/registration');
        }
        if ($submit && !$picked) {
            flash('error', t('reg.none_selected'));
            redirect('/registration');
        }
        DB::tx(function () use ($reg, $picked, $allowed, $units, $submit, $s): void {
            DB::exec('DELETE FROM registration_lines WHERE registration_id = ?', [$reg['id']]);
            foreach ($picked as $cid) {
                DB::insert('registration_lines', [
                    'registration_id' => $reg['id'], 'course_id' => $cid, 'category' => $allowed[$cid][0],
                    'attempt_no' => Reg::attemptNo((int) $s['id'], $cid, (int) $reg['id']),
                ]);
            }
            $upd = ['total_units' => $units];
            if ($submit) {
                $upd += ['status' => 'submitted', 'student_signed_at' => now(), 'return_reason' => null,
                    'advisor_by' => null, 'advisor_at' => null, 'head_by' => null, 'head_at' => null];
            }
            DB::update('registrations', $upd, 'id = ?', [$reg['id']]);
            Audit::log($submit ? 'reg.submit' : 'reg.save', 'registration', (int) $reg['id'], ['units' => $units, 'courses' => count($picked)]);
        });
        flash('success', t($submit ? 'reg.submitted' : 'reg.saved'));
        redirect('/registration');
    }

    public function print(int $id): void
    {
        $d = Reg::details($id) ?? $this->abort(404);
        $u = $this->user();
        $st = $d['student'];
        $ok = match ($u['role']) {
            'student' => (int) $st['user_id'] === (int) $u['id'],
            'advisor' => (int) $st['advisor_id'] === (int) $u['id'],
            'dept_head' => (int) $st['department_id'] === (int) $u['department_id'],
            default => true,
        };
        $ok ?: $this->abort(403);
        $this->render('registration/print', ['r' => $d], t('reg.form_title'));
    }

    /** Pending approvals for the signed-in approver. */
    public function queue(): void
    {
        $u = $this->user();
        [$status, $scope, $params] = match ($u['role']) {
            'advisor' => ['submitted', 's.advisor_id = ?', [$u['id']]],
            'dept_head' => ['advisor_ok', 's.department_id = ?', [$u['department_id']]],
            default => ['head_ok', '1 = 1', []],
        };
        $rows = DB::all(
            "SELECT r.*, s.full_name, s.university_no, s.semester_no, d.name_ar AS dept_ar, d.name_en AS dept_en
             FROM registrations r JOIN students s ON s.id = r.student_id JOIN departments d ON d.id = s.department_id
             WHERE r.status = ? AND $scope ORDER BY r.student_signed_at",
            array_merge([$status], $params)
        );
        $this->render('registration/queue', ['rows' => $rows, 'max' => Reg::maxUnits()], t('nav.approvals'));
    }

    public function decide(int $id): void
    {
        $u = $this->user();
        $decision = $this->pick('decision', ['approve', 'return']);
        $reg = DB::one('SELECT r.*, s.advisor_id, s.department_id FROM registrations r JOIN students s ON s.id = r.student_id WHERE r.id = ?', [$id]);
        if (!$reg || !$decision) {
            $this->abort(400);
        }
        [$from, $to, $by, $at, $inScope] = match ($u['role']) {
            'advisor' => ['submitted', 'advisor_ok', 'advisor_by', 'advisor_at', (int) $reg['advisor_id'] === (int) $u['id']],
            'dept_head' => ['advisor_ok', 'head_ok', 'head_by', 'head_at', (int) $reg['department_id'] === (int) $u['department_id']],
            default => ['head_ok', 'approved', 'registrar_by', 'registrar_at', true],
        };
        if ($reg['status'] !== $from || !$inScope) {
            $this->abort(403);
        }
        $reason = mb_substr($this->post('reason'), 0, 500);
        if ($decision === 'return') {
            if (mb_strlen($reason) < 3) {
                flash('error', t('review.reason_required'));
                redirect('/approvals');
            }
            DB::update('registrations', ['status' => 'returned', 'return_reason' => $reason], 'id = ?', [$id]);
        } else {
            if ((int) $reg['total_units'] > Reg::maxUnits()) {
                flash('error', t('reg.too_many_units', ['max' => Reg::maxUnits()]));
                redirect('/approvals');
            }
            DB::update('registrations', ['status' => $to, $by => $u['id'], $at => now()], 'id = ?', [$id]);
        }
        Audit::log('reg.' . $decision, 'registration', $id, ['by_role' => $u['role']]);
        flash('success', t('review.saved'));
        redirect('/approvals');
    }
}
