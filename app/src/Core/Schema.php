<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Database schema, defined once and rendered as DDL for MariaDB/MySQL or SQLite.
 *
 * Column type shorthands:
 *   id        auto-increment primary key
 *   int       integer            bigint   64-bit integer
 *   str:N     VARCHAR(N)         text     long text (MEDIUMTEXT on MySQL)
 *   date      DATE (YYYY-MM-DD)  datetime DATETIME (UTC, "YYYY-MM-DD HH:MM:SS")
 *   bool      0/1
 * Suffixes: "?" = nullable, "=X" = default value.
 * Dates and times are stored in UTC; the site time zone is applied when displaying.
 */
final class Schema
{
    public const VERSION = 1;

    /** @return array<string, array{cols: array<string,string>, unique?: list<list<string>>, index?: list<list<string>>, fk?: array<string,string>}> */
    public static function tables(): array
    {
        return [
            'users' => ['cols' => [
                'id' => 'id', 'name' => 'str:120', 'email' => 'str:190', 'password_hash' => 'str:255',
                'level' => 'int', 'active' => 'bool=1', 'must_change_password' => 'bool=0',
                'mfa_method' => 'str:12?', 'mfa_secret' => 'text?', 'mfa_confirmed_at' => 'datetime?',
                'totp_last_step' => 'bigint?', 'last_login_at' => 'datetime?',
                'created_at' => 'datetime', 'updated_at' => 'datetime',
            ], 'unique' => [['email']]],
            'recovery_codes' => ['cols' => [
                'id' => 'id', 'user_id' => 'int', 'code_hash' => 'str:64', 'used_at' => 'datetime?',
            ], 'index' => [['user_id']], 'fk' => ['user_id' => 'users']],
            'email_codes' => ['cols' => [
                'id' => 'id', 'user_id' => 'int', 'code_hash' => 'str:64', 'expires_at' => 'datetime',
                'attempts' => 'int=0', 'purpose' => 'str:20',
            ], 'index' => [['user_id']], 'fk' => ['user_id' => 'users']],
            'login_attempts' => ['cols' => [
                'id' => 'id', 'email' => 'str:190', 'ip' => 'str:64', 'success' => 'bool=0', 'created_at' => 'datetime',
            ], 'index' => [['email', 'created_at'], ['ip', 'created_at']]],
            'sessions' => ['cols' => [
                'id' => 'str:64', 'data' => 'text', 'user_id' => 'int?', 'created_at' => 'datetime',
                'last_seen_at' => 'datetime',
            ], 'pk' => 'id', 'index' => [['last_seen_at']]],
            'programs' => ['cols' => [
                'id' => 'id', 'meeting_date' => 'date', 'type' => 'str:12=regular', 'status' => 'str:12=draft',
                'heading_ward' => 'str:160?', 'heading_church' => 'str:160?', 'presiding' => 'str:160?',
                'conducting' => 'str:160?', 'announce_placement' => 'str:12=newpage', 'background' => 'str:120?',
                'created_by' => 'int?', 'updated_by' => 'int?', 'published_by' => 'int?', 'published_at' => 'datetime?',
                'created_at' => 'datetime', 'updated_at' => 'datetime',
            ], 'unique' => [['meeting_date']], 'index' => [['status', 'meeting_date']]],
            'program_items' => ['cols' => [
                'id' => 'id', 'program_id' => 'int', 'position' => 'int', 'type' => 'str:20',
                'label' => 'str:160?', 'value' => 'str:255?', 'book' => 'str:8?', 'number' => 'int?', 'extra' => 'str:255?',
            ], 'index' => [['program_id', 'position']], 'fk' => ['program_id' => 'programs']],
            'announcements' => ['cols' => [
                'id' => 'id', 'program_id' => 'int', 'position' => 'int', 'title' => 'str:200',
                'body_html' => 'text', 'photo' => 'str:80?', 'photo_alt' => 'str:255?', 'show_until' => 'date?',
                'created_at' => 'datetime', 'updated_at' => 'datetime',
            ], 'index' => [['program_id', 'position'], ['show_until']], 'fk' => ['program_id' => 'programs']],
            'hymns' => ['cols' => [
                'id' => 'id', 'book' => 'str:8', 'number' => 'int', 'title' => 'str:200',
            ], 'unique' => [['book', 'number']]],
            'missionaries' => ['cols' => [
                'id' => 'id', 'name' => 'str:160', 'mission' => 'str:200?', 'departure_date' => 'date?',
                'return_date' => 'date?', 'email' => 'str:190?', 'position' => 'int=0',
                'created_at' => 'datetime', 'updated_at' => 'datetime',
            ]],
            'callings' => ['cols' => [
                'id' => 'id', 'unit' => 'str:8', 'group_name' => 'str:80', 'name' => 'str:120',
                'branch_name' => 'str:120?', 'sort' => 'int',
            ], 'index' => [['unit', 'sort']]],
            'leaders' => ['cols' => [
                'id' => 'id', 'calling_id' => 'int?', 'custom_unit' => 'str:8?', 'custom_group' => 'str:80?',
                'custom_title' => 'str:120?', 'name' => 'str:160', 'position' => 'int=0',
            ], 'index' => [['calling_id']]],
            'media' => ['cols' => [
                'id' => 'id', 'file' => 'str:80', 'kind' => 'str:12', 'bytes' => 'int', 'width' => 'int', 'height' => 'int',
                'uploaded_by' => 'int?', 'created_at' => 'datetime',
            ], 'unique' => [['file']]],
            'backgrounds' => ['cols' => [
                'id' => 'id', 'name' => 'str:120', 'label' => 'str:120', 'source' => 'str:10', 'enabled' => 'bool=1',
                'sort' => 'int=0',
            ], 'unique' => [['name']]],
            'settings' => ['cols' => [
                'name' => 'str:80', 'value' => 'text', 'updated_at' => 'datetime',
            ], 'pk' => 'name'],
            'audit_log' => ['cols' => [
                'id' => 'id', 'user_id' => 'int?', 'user_name' => 'str:120?', 'action' => 'str:60',
                'subject' => 'str:200?', 'detail' => 'text?', 'ip' => 'str:64?', 'created_at' => 'datetime',
            ], 'index' => [['created_at']]],
            'archive_pdfs' => ['cols' => [
                'id' => 'id', 'meeting_date' => 'date?', 'file' => 'str:200', 'original_name' => 'str:200', 'bytes' => 'int',
                'created_at' => 'datetime',
            ], 'unique' => [['file']]],
            'install_record' => ['cols' => [
                'id' => 'id', 'accepted_at' => 'datetime', 'software_version' => 'str:20', 'owner_user_id' => 'int?',
                'owner_name' => 'str:120?', 'agreement_hash' => 'str:64', 'ip' => 'str:64?',
            ]],
        ];
    }

    /** Render CREATE TABLE statements for a driver ("mysql" or "sqlite"). @return list<string> */
    public static function ddl(string $driver): array
    {
        $out = [];
        foreach (self::tables() as $table => $def) {
            $lines = [];
            foreach ($def['cols'] as $col => $spec) {
                $lines[] = '  ' . $col . ' ' . self::colType($driver, $spec, $col === ($def['pk'] ?? null));
            }
            foreach ($def['unique'] ?? [] as $cols) {
                $lines[] = '  UNIQUE (' . implode(', ', $cols) . ')';
            }
            foreach ($def['fk'] ?? [] as $col => $ref) {
                $lines[] = "  FOREIGN KEY ($col) REFERENCES $ref(id) ON DELETE CASCADE";
            }
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $out[] = "CREATE TABLE IF NOT EXISTS $table (\n" . implode(",\n", $lines) . "\n)$suffix";
            foreach ($def['index'] ?? [] as $i => $cols) {
                $name = 'idx_' . $table . '_' . $i;
                $out[] = $driver === 'mysql'
                    ? "CREATE INDEX $name ON $table (" . implode(', ', $cols) . ')'
                    : "CREATE INDEX IF NOT EXISTS $name ON $table (" . implode(', ', $cols) . ')';
            }
        }
        return $out;
    }

    /** Names of every table this application creates, in creation order. @return list<string> */
    public static function tableNames(): array
    {
        return array_keys(self::tables());
    }

    /** Drop this application's tables (children first). Used only to clean up a failed installation. */
    public static function dropAll(Db $db): void
    {
        $mysql = $db->driver() === 'mysql';
        if ($mysql) {
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        }
        foreach (array_reverse(self::tableNames()) as $t) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $t);
        }
        if ($mysql) {
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /** Create all tables on the given connection. */
    public static function install(Db $db): void
    {
        foreach (self::ddl($db->driver()) as $sql) {
            $db->pdo()->exec($sql);
        }
    }

    private static function colType(string $driver, string $spec, bool $isPk): string
    {
        $nullable = str_contains($spec, '?');
        $default = null;
        if (preg_match('/=(.*)$/', $spec, $m)) {
            $default = $m[1];
        }
        $base = preg_replace('/[?=].*$/', '', $spec);
        [$type, $len] = array_pad(explode(':', $base), 2, null);
        $mysql = $driver === 'mysql';
        if ($type === 'id') {
            // Signed INT so it matches the INT columns that reference it (MySQL/MariaDB foreign keys need identical types).
            return $mysql ? 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        }
        $sqlType = match ($type) {
            'int' => $mysql ? 'INT' : 'INTEGER',
            'bigint' => $mysql ? 'BIGINT' : 'INTEGER',
            'str' => 'VARCHAR(' . (int) $len . ')',
            'text' => $mysql ? 'MEDIUMTEXT' : 'TEXT',
            'date' => $mysql ? 'DATE' : 'TEXT',
            'datetime' => $mysql ? 'DATETIME' : 'TEXT',
            'bool' => $mysql ? 'TINYINT(1)' : 'INTEGER',
            default => throw new \InvalidArgumentException("Unknown column type $type"),
        };
        $sql = $sqlType . ($nullable ? ' NULL' : ' NOT NULL');
        if ($default !== null) {
            $sql .= ' DEFAULT ' . (is_numeric($default) ? $default : "'" . $default . "'");
        }
        if ($isPk) {
            $sql .= ' PRIMARY KEY';
        }
        return $sql;
    }
}
