<?php
declare(strict_types=1);

namespace App\Core;

final class Upload
{
    private const IMAGE = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    private const DOC = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

    public static function maxBytes(): int
    {
        return cfg_int('MAX_UPLOAD_MB', 5) * 1024 * 1024;
    }

    public static function dir(string $sub): string
    {
        $d = ROOT . '/storage/' . $sub;
        if (!is_dir($d)) {
            mkdir($d, 0750, true);
        }
        return $d;
    }

    /**
     * Store an image/PDF. Type is decided by content sniffing, never by the client-sent name or type.
     * @return array{stored_name:string,original_name:string,mime:string,size:int}
     */
    public static function storeDocument(array $file, string $sub, bool $imageOnly = false): array
    {
        self::guard($file);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $allowed = $imageOnly ? self::IMAGE : self::DOC;
        if (!isset($allowed[$mime])) {
            throw new \InvalidArgumentException('upload.type');
        }
        if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
            throw new \InvalidArgumentException('upload.type');
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        self::move($file, self::dir($sub) . '/' . $stored);
        return ['stored_name' => $stored, 'original_name' => self::cleanName($file['name']), 'mime' => $mime, 'size' => (int) $file['size']];
    }

    /** Spreadsheet/CSV for grades or catalogs. @return array{stored_name:string,original_name:string,ext:string,sha256:string} */
    public static function storeSheet(array $file, string $sub): array
    {
        self::guard($file);
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 4);
        if (str_starts_with($head, 'PK')) {
            $ext = 'xlsx';
        } else {
            $raw = (string) file_get_contents($file['tmp_name']);
            if (str_contains($raw, "\0") || !mb_check_encoding($raw, 'UTF-8')) {
                throw new \InvalidArgumentException('upload.sheet');
            }
            $ext = 'csv';
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        self::move($file, self::dir($sub) . '/' . $stored);
        return [
            'stored_name' => $stored,
            'original_name' => self::cleanName($file['name']),
            'ext' => $ext,
            'sha256' => hash_file('sha256', self::dir($sub) . '/' . $stored),
        ];
    }

    private static function guard(array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException(($file['error'] ?? 0) === UPLOAD_ERR_NO_FILE ? 'upload.none' : 'upload.fail');
        }
        if ((int) $file['size'] > self::maxBytes() || (int) $file['size'] === 0) {
            throw new \InvalidArgumentException('upload.size');
        }
    }

    private static function move(array $file, string $dest): void
    {
        $ok = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], $dest) : @rename($file['tmp_name'], $dest);
        if (!$ok) {
            throw new \RuntimeException('upload.fail');
        }
        @chmod($dest, 0640);
    }

    private static function cleanName(string $n): string
    {
        $n = preg_replace('/[^\p{L}\p{N} ._-]/u', '_', basename($n)) ?? 'file';
        return mb_substr($n, 0, 120);
    }

    /** Stream a stored private file. */
    public static function serve(string $sub, string $stored, string $mime, string $downloadName, bool $inline = true): never
    {
        $path = self::dir($sub) . '/' . basename($stored);
        if (!is_file($path)) {
            View::error(404);
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
        $disp = $inline ? 'inline' : 'attachment';
        header('Content-Disposition: ' . $disp . "; filename*=UTF-8''" . rawurlencode($downloadName));
        readfile($path);
        exit;
    }
}
