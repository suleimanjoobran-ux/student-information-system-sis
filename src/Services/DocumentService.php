<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class DocumentService
{
    public const KINDS = ['photo', 'id_doc', 'secondary_cert'];

    /** Latest (non-superseded) document of each kind. @return array<string,array> */
    public static function latest(int $studentId): array
    {
        $out = [];
        foreach (DB::all("SELECT * FROM documents WHERE student_id = ? AND status <> 'superseded' ORDER BY id ASC", [$studentId]) as $d) {
            $out[$d['kind']] = $d;
        }
        return $out;
    }

    /** Recompute students.docs_status / docs_locked from the latest documents. */
    public static function recompute(int $studentId): string
    {
        $docs = self::latest($studentId);
        $status = 'incomplete';
        $locked = 0;
        $anyRejected = false;
        $allPresent = true;
        $allApproved = true;
        foreach (self::KINDS as $k) {
            if (!isset($docs[$k])) {
                $allPresent = false;
                $allApproved = false;
                continue;
            }
            if ($docs[$k]['status'] === 'rejected') {
                $anyRejected = true;
            }
            if ($docs[$k]['status'] !== 'approved') {
                $allApproved = false;
            }
        }
        if (!$anyRejected && $allPresent) {
            $status = $allApproved ? 'approved' : 'pending';
            $locked = $allApproved ? 1 : 0;
        }
        DB::update('students', ['docs_status' => $status, 'docs_locked' => $locked], 'id = ?', [$studentId]);
        return $status;
    }
}
