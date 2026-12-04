<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Lang;

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, array $params = []): string
{
    return Lang::t($key, $params);
}

function base_path(): string
{
    return rtrim(Env::get('APP_BASE', '') ?? '', '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function redirect(string $to): never
{
    header('Location: ' . (str_starts_with($to, 'http') ? $to : url($to)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $message];
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

/** Convert Arabic-Indic and Persian digits to ASCII digits. */
function norm_digits(string $s): string
{
    return strtr($s, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '،' => ',',
    ]);
}

/** Dates are always shown as ISO (YYYY-MM-DD) so day/month can never be confused. */
/** Keep numbers like 2026-2027 or 2026-12-04 left-to-right inside right-to-left Arabic text (bidi isolate). */
function ltr_isolate(string $s): string
{
    return preg_replace('/\d{4}-\d{2,4}(?:-\d{2})?(?: \d{2}:\d{2})?/', "\u{2066}$0\u{2069}", $s) ?? $s;
}

function fmt_date(?string $dt): string
{
    return $dt ? ltr_isolate(substr($dt, 0, 10)) : '—';
}

function fmt_dt(?string $dt): string
{
    return $dt ? ltr_isolate(substr($dt, 0, 16)) : '—';
}

function cfg_int(string $key, int $default): int
{
    return (int) (Env::get($key, (string) $default) ?? $default);
}

function college_name(): string
{
    return Lang::code() === 'ar'
        ? (Env::get('COLLEGE_NAME_AR', 'كلية الدليل المتميز للعلوم الطبية') ?? '')
        : (Env::get('COLLEGE_NAME_EN', 'Adalel Almotamyz College of Medical Sciences') ?? '');
}

/** Localised name from a row that has name_ar / name_en columns. */
function lname(?array $row, string $base = 'name'): string
{
    if (!$row) {
        return '';
    }
    $primary = $row[$base . '_' . Lang::code()] ?? '';
    return ltr_isolate($primary !== '' ? (string) $primary : (string) ($row[$base . '_ar'] ?? $row[$base . '_en'] ?? ''));
}

function nav_items(string $role): array
{
    $map = [
        'student'          => [['/', 'nav.home'], ['/documents', 'nav.documents'], ['/registration', 'nav.registration'], ['/results', 'nav.results']],
        'admission'        => [['/', 'nav.home'], ['/students', 'nav.students']],
        'registrar'        => [['/', 'nav.home'], ['/review/documents', 'nav.review_docs'], ['/approvals', 'nav.approvals'], ['/grades', 'nav.grades'], ['/students', 'nav.students'], ['/catalog/courses', 'nav.catalog'], ['/reports', 'nav.reports'], ['/audit', 'nav.audit']],
        'advisor'          => [['/', 'nav.home'], ['/approvals', 'nav.approvals']],
        'dept_head'        => [['/', 'nav.home'], ['/approvals', 'nav.approvals'], ['/appeals', 'nav.appeals']],
        'academic_affairs' => [['/', 'nav.home'], ['/grades', 'nav.grades'], ['/appeals', 'nav.appeals'], ['/reports', 'nav.reports']],
        'dean'             => [['/', 'nav.home'], ['/grades', 'nav.grades'], ['/appeals', 'nav.appeals'], ['/catalog/courses', 'nav.catalog'], ['/reports', 'nav.reports'], ['/audit', 'nav.audit']],
        'council'          => [['/', 'nav.home'], ['/grades', 'nav.grades'], ['/appeals', 'nav.appeals'], ['/catalog/courses', 'nav.catalog'], ['/reports', 'nav.reports'], ['/audit', 'nav.audit']],
        'it_admin'         => [['/', 'nav.home'], ['/admin/users', 'nav.users'], ['/admin/health', 'nav.health']],
    ];
    return $map[$role] ?? [['/', 'nav.home']];
}

function current_user(): ?array
{
    return Auth::user();
}

/** Status pill; label comes from the translation key "<group>.<status>". */
function badge(string $group, string $status): string
{
    return '<span class="badge b-' . e($status) . '">' . e(t($group . '.' . $status)) . '</span>';
}

function role_label(string $role): string
{
    return t('role.' . $role);
}
