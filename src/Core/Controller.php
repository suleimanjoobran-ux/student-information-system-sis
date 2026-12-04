<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function user(): array
    {
        return Auth::user() ?? [];
    }

    protected function render(string $view, array $data = [], string $title = ''): void
    {
        View::render($view, $data, $title);
    }

    protected function post(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    protected function postInt(string $key): int
    {
        return (int) norm_digits($this->post($key, '0'));
    }

    protected function abort(int $code): never
    {
        View::error($code);
    }

    protected function keepOld(): void
    {
        $old = $_POST;
        unset($old['password'], $old['password2'], $old['_csrf']);
        $_SESSION['old'] = $old;
    }

    protected function postStr(string $key): string
    {
        return $this->post($key);
    }

    /** Student row for the signed-in student user (403 if none). */
    protected function student(): array
    {
        return Auth::student() ?? $this->abort(403);
    }

    protected function download(string $filename, string $mime, string $bytes): never
    {
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
        echo $bytes;
        exit;
    }

    /** Send rows as .xlsx (default) or UTF-8 CSV with BOM so Excel shows Arabic correctly. */
    protected function sheetDownload(string $name, array $rows): never
    {
        if (($_GET['format'] ?? 'xlsx') === 'csv') {
            $fh = fopen('php://temp', 'r+');
            foreach ($rows as $r) {
                fputcsv($fh, array_map(static function ($v) {
                    $v = (string) $v;
                    return ($v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && !is_numeric($v)) ? "'" . $v : $v;
                }, $r), ',', '"', '');
            }
            rewind($fh);
            $this->download($name . '.csv', 'text/csv; charset=UTF-8', "\xEF\xBB\xBF" . stream_get_contents($fh));
        }
        $this->download($name . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', Xlsx::build($rows, Lang::dir() === 'rtl', $name));
    }

    /** Validate a mandatory enum-like POST value. */
    protected function pick(string $key, array $allowed): ?string
    {
        $v = $this->post($key);
        return in_array($v, $allowed, true) ? $v : null;
    }
}
