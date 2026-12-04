<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Services\RegistrationService;

final class HomeController extends Controller
{
    public function index(): void
    {
        $u = $this->user();
        $cards = [];
        $steps = [];
        $c = static fn (string $sql, array $p = []): int => (int) DB::val($sql, $p);

        switch ($u['role']) {
            case 'student':
                $s = Auth::student();
                $term = RegistrationService::activeTerm();
                $reg = $s && $term ? DB::one('SELECT * FROM registrations WHERE student_id = ? AND term_id = ?', [$s['id'], $term['id']]) : null;
                $steps = [
                    ['key' => 'step.docs', 'state' => $s['docs_status'] ?? 'incomplete', 'href' => '/documents'],
                    ['key' => 'step.registration', 'state' => $reg['status'] ?? 'none', 'href' => '/registration'],
                    ['key' => 'step.results', 'state' => $s && $c("SELECT COUNT(*) FROM grade_entries WHERE student_id = ? AND status IN ('provisional','verified','final') AND superseded_by IS NULL", [$s['id']]) > 0 ? 'available' : 'none', 'href' => '/results'],
                ];
                break;
            case 'admission':
                $cards[] = ['home.students_total', $c('SELECT COUNT(*) FROM students'), '/students'];
                $cards[] = ['home.students_inactive', $c('SELECT COUNT(*) FROM students WHERE user_id IS NULL'), '/students'];
                break;
            case 'registrar':
                $cards[] = ['home.docs_pending', $c("SELECT COUNT(*) FROM students WHERE docs_status = 'pending'"), '/review/documents'];
                $cards[] = ['home.change_requests', $c("SELECT COUNT(*) FROM change_requests WHERE status = 'pending'"), '/review/documents'];
                $cards[] = ['home.reg_waiting_registrar', $c("SELECT COUNT(*) FROM registrations WHERE status = 'head_ok'"), '/approvals'];
                $cards[] = ['home.batches_to_verify', $c("SELECT COUNT(*) FROM grade_batches WHERE status = 'provisional'"), '/grades'];
                break;
            case 'advisor':
                $cards[] = ['home.reg_waiting_advisor', $c("SELECT COUNT(*) FROM registrations r JOIN students s ON s.id = r.student_id WHERE r.status = 'submitted' AND s.advisor_id = ?", [$u['id']]), '/approvals'];
                break;
            case 'dept_head':
                $cards[] = ['home.reg_waiting_head', $c("SELECT COUNT(*) FROM registrations r JOIN students s ON s.id = r.student_id WHERE r.status = 'advisor_ok' AND s.department_id = ?", [$u['department_id']]), '/approvals'];
                $cards[] = ['home.appeals_open', $c("SELECT COUNT(*) FROM appeals a JOIN students s ON s.id = a.student_id WHERE a.status IN ('submitted','accepted') AND s.department_id = ?", [$u['department_id']]), '/appeals'];
                break;
            case 'academic_affairs':
                $cards[] = ['home.batches_to_publish', $c("SELECT COUNT(*) FROM grade_batches WHERE status = 'uploaded' AND uploaded_by <> ?", [$u['id']]), '/grades'];
                $cards[] = ['home.appeals_to_correct', $c("SELECT COUNT(*) FROM appeals WHERE status = 'accepted'"), '/appeals'];
                break;
            case 'dean':
            case 'council':
                $cards[] = ['home.batches_to_approve', $c("SELECT COUNT(*) FROM grade_batches WHERE status = 'verified'"), '/grades'];
                $cards[] = ['home.appeals_to_decide', $c("SELECT COUNT(*) FROM appeals WHERE status = 'submitted'"), '/appeals'];
                break;
            case 'it_admin':
                $cards[] = ['home.users_total', $c('SELECT COUNT(*) FROM users'), '/admin/users'];
                break;
        }
        $this->render('home/index', ['cards' => $cards, 'steps' => $steps], t('nav.home'));
    }
}
