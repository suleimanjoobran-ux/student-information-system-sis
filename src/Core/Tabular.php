<?php
declare(strict_types=1);

namespace App\Core;

/** Reads CSV or XLSX into rows and maps header names (Arabic or English) to canonical keys. */
final class Tabular
{
    public const MAX_ROWS = 5000;

    /** @return array<int,array<int,string>> */
    public static function read(string $path, string $ext): array
    {
        $rows = $ext === 'xlsx' ? Xlsx::read($path) : self::readCsv($path);
        if (count($rows) > self::MAX_ROWS + 1) {
            throw new \InvalidArgumentException('sheet.toolarge');
        }
        return $rows;
    }

    /** @return array<int,array<int,string>> */
    private static function readCsv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $first = strtok($raw, "\n") ?: '';
        $delims = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($delims);
        $delim = array_key_first($delims);
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, (string) $delim, '"', '')) !== false) {
            if ($r === [null]) {
                continue;
            }
            $rows[] = array_map(static fn ($c) => trim((string) $c), $r);
        }
        fclose($fh);
        return $rows;
    }

    /**
     * @param array<int,array<int,string>> $rows
     * @param array<string,array<int,string>> $aliases canonical => accepted header names (lowercase)
     * @return array{map:array<string,int>,missing:array<int,string>,data:array<int,array<int,string>>}
     */
    public static function header(array $rows, array $aliases, array $required): array
    {
        $head = array_map(static fn ($h) => mb_strtolower(trim($h)), $rows[0] ?? []);
        $map = [];
        foreach ($aliases as $canon => $names) {
            foreach ($head as $i => $h) {
                if (in_array($h, $names, true)) {
                    $map[$canon] = $i;
                    break;
                }
            }
        }
        return ['map' => $map, 'missing' => array_values(array_diff($required, array_keys($map))), 'data' => array_slice($rows, 1)];
    }

    public static function cell(array $row, array $map, string $key): string
    {
        return isset($map[$key]) ? trim(norm_digits((string) ($row[$map[$key]] ?? ''))) : '';
    }

    public static function isBlank(array $row): bool
    {
        return trim(implode('', $row)) === '';
    }
}
