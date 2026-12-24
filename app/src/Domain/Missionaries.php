<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Clock;
use SPM\Core\Db;

/**
 * Ward missionaries. Public page hides a missionary automatically on their return date.
 */
final class Missionaries
{
    /** @return list<array> everyone, for editors */
    public static function all(): array
    {
        return Db::get()->all('SELECT * FROM missionaries ORDER BY position, name');
    }

    /** Shown on the public site: switched on and at least one missionary currently serving. */
    public static function isVisible(): bool
    {
        return \SPM\Core\Settings::bool('show_missionaries') && self::serving() !== [];
    }

    /** Title for the page and button: "Ward Missionaries" or "Branch Missionaries". */
    public static function title(): string
    {
        return \SPM\Domain\Leadership::unitLabel('ward') . ' Missionaries';
    }

    /** @return list<array> those still serving (no return date, or return date after today) */
    public static function serving(?string $today = null): array
    {
        $today ??= Clock::today();
        return array_values(array_filter(self::all(), static fn ($m) => !$m['return_date'] || $m['return_date'] > $today));
    }

    /** Replace the whole list from the editor's rows (in order). */
    public static function saveAll(array $rows): int
    {
        $db = Db::get();
        return $db->transaction(static function (Db $db) use ($rows) {
            $db->delete('missionaries', '1 = 1');
            $pos = 0;
            $now = Clock::utc();
            foreach ($rows as $r) {
                $name = trim((string) ($r['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $email = trim((string) ($r['email'] ?? ''));
                $db->insert('missionaries', [
                    'name' => mb_substr($name, 0, 160),
                    'mission' => mb_substr(trim((string) ($r['mission'] ?? '')), 0, 200) ?: null,
                    'departure_date' => self::date($r['departure_date'] ?? ''),
                    'return_date' => self::date($r['return_date'] ?? ''),
                    'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190) : null,
                    'position' => ++$pos, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            return $pos;
        });
    }

    /**
     * Import the old missionaries.csv (comma, semicolon or tab; any column order with headers
     * like Name, Mission, Departure, Return, Email). Returns the number of rows read.
     */
    public static function importCsv(string $text): int
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!preg_match('//u', $text)) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($text, "\r\n") ?: '';
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $sep = (string) array_key_first($counts);
        $fh = fopen('php://memory', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $header = null;
        $rows = [];
        while (($row = fgetcsv($fh, null, $sep, '"', '')) !== false) {
            $row = array_map(static fn ($v) => trim((string) $v), $row);
            if (implode('', $row) === '') {
                continue;
            }
            if ($header === null) {
                $header = array_map(static fn ($h) => mb_strtolower($h), $row);
                continue;
            }
            $get = static function (array $keys) use ($header, $row): string {
                foreach ($header as $i => $h) {
                    foreach ($keys as $k) {
                        if (str_contains($h, $k)) {
                            return $row[$i] ?? '';
                        }
                    }
                }
                return '';
            };
            $rows[] = [
                'name' => $get(['name']), 'mission' => $get(['mission']),
                'departure_date' => $get(['depart', 'start', 'enter']), 'return_date' => $get(['return', 'release', 'end']),
                'email' => $get(['email', 'e-mail']),
            ];
        }
        fclose($fh);
        $key = static fn (string $n): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $n)));
        $merged = [];
        foreach (self::all() as $m) {
            $merged[$key((string) $m['name'])] = $m;
        }
        foreach ($rows as $r) {
            $k = $key($r['name']);
            if ($k === '') {
                continue;
            }
            // Someone already listed is updated; empty cells never erase what is there.
            $merged[$k] = array_merge($merged[$k] ?? [], array_filter($r, static fn ($v) => $v !== ''));
        }
        if (!$rows || !array_filter(array_column($rows, 'name'))) {
            return 0; // nothing usable in the file: leave the list alone
        }
        self::saveAll(array_values($merged));
        return count(array_filter(array_column($rows, 'name')));
    }

    /** Accepts 2027-06-10, 2027.06.10, 6/10/2027, "June 2027", "Jun 2027"; returns Y-m-d or null. */
    public static function date(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d{4})[-.\/](\d{1,2})[-.\/](\d{1,2})$/', $v, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $v, $m)) {
            return checkdate((int) $m[1], (int) $m[2], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]) : null;
        }
        $d = \DateTimeImmutable::createFromFormat('!F Y', $v) ?: \DateTimeImmutable::createFromFormat('!M Y', $v);
        return $d ? $d->format('Y-m-d') : null;
    }
}
