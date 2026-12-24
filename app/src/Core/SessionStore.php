<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Session storage in the `sessions` table. Session ids are stored only as SHA-256 hashes,
 * so a copy of the database cannot be used to hijack a session.
 */
final class SessionStore implements \SessionHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $row = Db::get()->one('SELECT data FROM sessions WHERE id = :id', ['id' => hash('sha256', $id)]);
        return $row['data'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $db = Db::get();
        $key = hash('sha256', $id);
        $now = gmdate('Y-m-d H:i:s');
        $userId = $_SESSION['user_id'] ?? null;
        $n = $db->update('sessions', ['data' => $data, 'last_seen_at' => $now, 'user_id' => $userId], 'id = :id', ['id' => $key]);
        if ($n === 0 && $db->value('SELECT COUNT(*) FROM sessions WHERE id = :id', ['id' => $key]) == 0) {
            $db->insert('sessions', ['id' => $key, 'data' => $data, 'user_id' => $userId, 'created_at' => $now, 'last_seen_at' => $now]);
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        Db::get()->delete('sessions', 'id = :id', ['id' => hash('sha256', $id)]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $cut = gmdate('Y-m-d H:i:s', time() - $max_lifetime);
        return Db::get()->delete('sessions', 'last_seen_at < :cut', ['cut' => $cut]);
    }

}
