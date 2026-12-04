<?php
declare(strict_types=1);

namespace App\Core;

/** Append-only, hash-chained audit trail: each row's hash covers the previous row's hash. */
final class Audit
{
    private const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public static function log(string $action, string $entity = '', ?int $entityId = null, array $details = [], ?int $userId = null): void
    {
        $user = Auth::user();
        if ($userId !== null) {
            $user = ['id' => $userId];
        }
        $ts = now();
        $payload = json_encode([
            'u' => $user['id'] ?? null,
            'a' => $action,
            'e' => $entity,
            'i' => $entityId,
            'd' => $details,
            't' => $ts,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        DB::tx(static function () use ($user, $action, $entity, $entityId, $payload, $ts): void {
            $prev = (string) (DB::val('SELECT hash FROM audit_log ORDER BY id DESC LIMIT 1') ?? self::GENESIS);
            DB::insert('audit_log', [
                'user_id' => $user['id'] ?? null,
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId,
                'payload' => $payload,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => $ts,
                'prev_hash' => $prev,
                'hash' => hash('sha256', $prev . $payload),
            ]);
        });
    }

    /** @return array{ok:bool,checked:int,broken_at:?int} */
    public static function verify(): array
    {
        $prev = self::GENESIS;
        $n = 0;
        foreach (DB::all('SELECT id, payload, prev_hash, hash FROM audit_log ORDER BY id ASC') as $r) {
            $n++;
            if ($r['prev_hash'] !== $prev || !hash_equals(hash('sha256', $prev . $r['payload']), $r['hash'])) {
                return ['ok' => false, 'checked' => $n, 'broken_at' => (int) $r['id']];
            }
            $prev = $r['hash'];
        }
        return ['ok' => true, 'checked' => $n, 'broken_at' => null];
    }
}
