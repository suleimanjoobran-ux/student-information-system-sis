<?php
declare(strict_types=1);

namespace App\Core;

use ZipArchive;

/** Minimal dependency-free .xlsx reader/writer (first sheet, plain values only). */
final class Xlsx
{
    private const MAX_PART_BYTES = 20 * 1024 * 1024;

    /** @return array<int,array<int,string>> */
    public static function read(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('sheet.unreadable');
        }
        try {
            $shared = [];
            $ssXml = self::part($zip, 'xl/sharedStrings.xml');
            if ($ssXml !== null) {
                $sx = self::xml($ssXml);
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $shared[] = (string) $si->t;
                    } else {
                        $s = '';
                        foreach ($si->r as $r) {
                            $s .= (string) $r->t;
                        }
                        $shared[] = $s;
                    }
                }
            }
            $sheetName = 'xl/worksheets/sheet1.xml';
            if ($zip->locateName($sheetName) === false) {
                $sheetName = null;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $n = (string) $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $n)) {
                        $sheetName = $n;
                        break;
                    }
                }
            }
            if ($sheetName === null) {
                throw new \InvalidArgumentException('sheet.unreadable');
            }
            $sx = self::xml((string) self::part($zip, $sheetName));
            $rows = [];
            foreach ($sx->sheetData->row ?? [] as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $col = self::colIndex((string) $c['r']);
                    $type = (string) $c['t'];
                    if ($type === 's') {
                        $val = $shared[(int) $c->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = (string) $c->is->t;
                    } else {
                        $val = (string) $c->v;
                    }
                    $cells[$col] = trim($val);
                }
                if ($cells) {
                    $max = max(array_keys($cells));
                    $line = [];
                    for ($i = 0; $i <= $max; $i++) {
                        $line[] = $cells[$i] ?? '';
                    }
                    $rows[] = $line;
                } else {
                    $rows[] = [];
                }
            }
            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function part(ZipArchive $zip, string $name): ?string
    {
        $idx = $zip->locateName($name);
        if ($idx === false) {
            return null;
        }
        $stat = $zip->statIndex($idx);
        if (($stat['size'] ?? 0) > self::MAX_PART_BYTES) {
            throw new \InvalidArgumentException('sheet.toolarge');
        }
        $data = $zip->getFromIndex($idx);
        return $data === false ? null : $data;
    }

    private static function xml(string $data): \SimpleXMLElement
    {
        if (stripos($data, '<!DOCTYPE') !== false || stripos($data, '<!ENTITY') !== false) {
            throw new \InvalidArgumentException('sheet.unreadable');
        }
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string($data, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if ($x === false) {
            throw new \InvalidArgumentException('sheet.unreadable');
        }
        return $x;
    }

    private static function colIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/', strtoupper($ref), $m);
        $n = 0;
        foreach (str_split($m[0] ?? 'A') as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }

    private static function colName(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    /** @param array<int,array<int,string|int|float|null>> $rows */
    public static function build(array $rows, bool $rtl = true, string $sheet = 'Sheet1'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"' . ($rtl ? ' rightToLeft="1"' : '') . '/></sheetViews><sheetData>';
        foreach ($rows as $r => $row) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $v) {
                $ref = self::colName($c) . ($r + 1);
                if (is_int($v) || is_float($v)) {
                    $xml .= '<c r="' . $ref . '"><v>' . $v . '</v></c>';
                } else {
                    $s = (string) $v;
                    // Neutralise spreadsheet formula injection.
                    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($s)) {
                        $s = "'" . $s;
                    }
                    $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . htmlspecialchars(mb_substr($sheet, 0, 30), ENT_XML1 | ENT_QUOTES) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $bin;
    }
}
