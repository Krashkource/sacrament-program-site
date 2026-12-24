<?php
declare(strict_types=1);

namespace SPM\Core;

use PDO;
use PDOStatement;

/**
 * Thin PDO wrapper. Every query uses bound parameters (prepared statements).
 *
 * Production uses MariaDB or MySQL (driver "mysql"); the automated tests use SQLite.
 * Queries are written in the portable subset both understand.
 */
final class Db
{
    private static ?Db $instance = null;

    private function __construct(private PDO $pdo, private string $driver)
    {
    }

    /** Connect from config (db.driver, db.host, db.port, db.name, db.user, db.pass, db.path). */
    public static function connect(?array $cfg = null): Db
    {
        $cfg ??= (array) Config::get('db', []);
        $driver = $cfg['driver'] ?? 'mysql';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($driver === 'sqlite') {
            $pdo = new PDO('sqlite:' . ($cfg['path'] ?? ':memory:'), null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $cfg['host'] ?? 'localhost',
                (int) ($cfg['port'] ?? 3306),
                $cfg['name'] ?? ''
            );
            $pdo = new PDO($dsn, $cfg['user'] ?? '', $cfg['pass'] ?? '', $options);
            $pdo->exec("SET time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
        }
        return new Db($pdo, $driver);
    }

    /** Shared connection for the request. */
    public static function get(): Db
    {
        return self::$instance ??= self::connect();
    }

    /** Replace the shared connection (tests, installer). */
    public static function set(?Db $db): void
    {
        self::$instance = $db;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** Run a statement with parameters. */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $name = is_int($k) ? $k + 1 : (str_starts_with($k, ':') ? $k : ':' . $k);
            $type = match (true) {
                is_int($v) => PDO::PARAM_INT,
                is_bool($v) => PDO::PARAM_INT,
                $v === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, is_bool($v) ? (int) $v : $v, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /** @return array<string,mixed>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $v = $this->run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Insert a row; returns the new id. Column names come from code, never from input. */
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            self::ident($table),
            implode(', ', array_map([self::class, 'ident'], $cols)),
            implode(', ', array_map(static fn ($c) => ':' . $c, $cols))
        );
        $this->run($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    /** Update rows matching $where (an SQL fragment with its own named params). */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $sets[] = self::ident($col) . ' = :set_' . $col;
            $params['set_' . $col] = $val;
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', self::ident($table), implode(', ', $sets), $where);
        return $this->run($sql, $params + $whereParams)->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->run(sprintf('DELETE FROM %s WHERE %s', self::ident($table), $where), $params)->rowCount();
    }

    /** Run $fn inside a transaction. */
    public function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Server version string, e.g. "12.3.2-MariaDB" or "8.4.3". */
    public function serverVersion(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    }

    /** Quote an identifier that comes from code (letters, digits, underscore only). */
    public static function ident(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Bad identifier');
        }
        return $name;
    }
}
