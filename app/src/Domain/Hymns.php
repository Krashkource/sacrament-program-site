<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Db;

/**
 * Hymn numbers and titles for both hymnbooks (titles only, never hymn text).
 *  - "1985": Hymns of The Church of Jesus Christ of Latter-day Saints (1985)
 *  - "hfhc": Hymns—For Home and Church (numbers temporary until the printed edition)
 */
final class Hymns
{
    public const BOOKS = ['1985' => 'Hymns', 'hfhc' => 'Hymns—For Home and Church'];

    public static function title(string $book, int $number): ?string
    {
        $v = Db::get()->value('SELECT title FROM hymns WHERE book = :b AND number = :n', ['b' => $book, 'n' => $number]);
        return $v === null ? null : (string) $v;
    }

    /** How a hymn's book and number print under its title, e.g. "Hymns 206". */
    public static function reference(?string $book, ?int $number): string
    {
        if (!$book || !$number || !isset(self::BOOKS[$book])) {
            return '';
        }
        return self::BOOKS[$book] . ' ' . $number;
    }

    /** @return list<array{number:int,title:string}> */
    public static function list(string $book): array
    {
        return Db::get()->all('SELECT number, title FROM hymns WHERE book = :b ORDER BY number', ['b' => $book]);
    }

    /**
     * Replace a book's list from "number|title" lines. Lines starting with # are ignored.
     * Returns the number of hymns stored.
     */
    public static function import(string $book, string $text): int
    {
        if (!isset(self::BOOKS[$book])) {
            throw new \InvalidArgumentException('Unknown hymnbook.');
        }
        $rows = self::parse($text);
        $db = Db::get();
        $db->transaction(static function (Db $db) use ($book, $rows) {
            $db->delete('hymns', 'book = :b', ['b' => $book]);
            foreach ($rows as $n => $t) {
                $db->insert('hymns', ['book' => $book, 'number' => $n, 'title' => $t]);
            }
        });
        return count($rows);
    }

    /** @return array<int,string> number => title */
    private static function parse(string $text): array
    {
        $rows = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('/^(\d{1,4})\s*[|\t.]\s*(.+)$/u', $line, $m)) {
                $rows[(int) $m[1]] = mb_substr(trim($m[2]), 0, 200);
            }
        }
        return $rows;
    }

    /** How many hymns a text contains. */
    public static function count(string $text): int
    {
        return count(self::parse($text));
    }

    /** Load the bundled lists from app/data (installer). */
    public static function seed(): void
    {
        self::import('1985', (string) file_get_contents(SPM_APP . '/data/hymns-1985.txt'));
        self::import('hfhc', (string) file_get_contents(SPM_APP . '/data/hymns-hfhc.txt'));
    }

    /** The list as editable text. */
    public static function export(string $book): string
    {
        return implode("\n", array_map(static fn ($r) => $r['number'] . '|' . $r['title'], self::list($book)));
    }
}
