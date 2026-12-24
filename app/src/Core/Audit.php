<?php
declare(strict_types=1);

namespace SPM\Core;

use SPM\Auth\Auth;

/**
 * The change log: who did what, and when.
 */
final class Audit
{
    public static function log(string $action, ?string $subject = null, ?string $detail = null, ?Request $req = null): void
    {
        $user = Auth::user();
        Db::get()->insert('audit_log', [
            'user_id' => $user['id'] ?? null,
            'user_name' => $user['name'] ?? null,
            'action' => mb_substr($action, 0, 60),
            'subject' => $subject === null ? null : mb_substr($subject, 0, 200),
            'detail' => $detail,
            'ip' => $req?->ip(),
            'created_at' => Clock::utc(),
        ]);
    }

    /** @return list<array<string,mixed>> */
    public static function recent(int $limit = 200, int $offset = 0): array
    {
        return Db::get()->all(
            'SELECT * FROM audit_log ORDER BY id DESC LIMIT ' . max(1, min(500, $limit)) . ' OFFSET ' . max(0, $offset)
        );
    }
}
