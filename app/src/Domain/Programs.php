<?php
declare(strict_types=1);

namespace SPM\Domain;

use DateTimeImmutable;
use SPM\Core\Clock;
use SPM\Core\Db;
use SPM\Core\Settings;

/**
 * Programs: storage, standard layouts and the public visibility rules.
 *
 * Visibility rule (specification, "Public site"):
 *  - Only published programs are ever public.
 *  - A program becomes public at 12:00 a.m. on the Monday of its own Monday–Sunday week.
 *  - The current program is the earliest public program dated today or later;
 *    if there is none, the most recent past program.
 */
final class Programs
{
    public const TYPES = ['regular' => 'Regular Sacrament Meeting', 'fast' => 'Fast and Testimony Meeting'];
    public const STATUSES = ['draft' => 'Draft', 'review' => 'Awaiting review', 'published' => 'Published'];

    private const FIRST_DATE = '2000-01-01';
    private const LAST_DATE = '2100-12-31';

    /** Item types the editor offers. */
    public const ITEM_TYPES = [
        'hymn' => 'Hymn',
        'prayer' => 'Prayer',
        'speaker' => 'Speaker',
        'music' => 'Musical number',
        'recitation' => 'Recitation',
        'testimonies' => 'Testimonies',
        'business' => 'Ward business',
        'sacrament' => 'Administration of the sacrament',
        'custom' => 'Custom row',
        'center' => 'Centered line',
    ];

    /** Monday 00:00 (site time) of the week containing $ymd, as Y-m-d. */
    public static function weekStart(string $ymd): string
    {
        $d = new DateTimeImmutable($ymd, Clock::zone());
        $dow = (int) $d->format('N'); // 1 = Monday ... 7 = Sunday
        return $d->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');
    }

    /** Is this program visible to the public right now? */
    public static function isPublic(array $p, ?string $today = null): bool
    {
        $today ??= Clock::today();
        return $p['status'] === 'published' && self::weekStart($p['meeting_date']) <= $today;
    }

    /** Published programs dated $from to $to, newest first. @return list<array> */
    private static function published(string $from, string $to): array
    {
        return Db::get()->all(
            "SELECT * FROM programs WHERE status = 'published' AND meeting_date BETWEEN :a AND :b ORDER BY meeting_date DESC",
            ['a' => $from, 'b' => $to]
        );
    }

    /** The next Sunday, or $ymd itself when it is one. Also the last date that can be public on that day. */
    public static function nextSunday(string $ymd): string
    {
        return (new DateTimeImmutable(self::weekStart($ymd)))->modify('+6 days')->format('Y-m-d');
    }

    /** All programs visible to the public, newest first. @return list<array> */
    public static function publicList(?string $today = null): array
    {
        return self::published(self::FIRST_DATE, self::nextSunday($today ?? Clock::today()));
    }

    /** The program the countdown opens, or null. */
    public static function current(?string $today = null): ?array
    {
        $today ??= Clock::today();
        $upcoming = self::published($today, self::nextSunday($today));
        return $upcoming ? end($upcoming) : Db::get()->one(
            "SELECT * FROM programs WHERE status = 'published' AND meeting_date < :d ORDER BY meeting_date DESC LIMIT 1",
            ['d' => $today]
        );
    }

    /**
     * What the public list shows (newest first): every public program or, when past programs
     * are switched off, only this week's; failing that, the most recent one.
     * @return list<array>
     */
    public static function listForPublic(?string $today = null): array
    {
        $today ??= Clock::today();
        if (Settings::bool('show_past_programs')) {
            return self::publicList($today);
        }
        return self::published($today, self::nextSunday($today)) ?: array_filter([self::current($today)]);
    }

    /** Programs dated $today or later, soonest first. @return list<array> */
    public static function upcoming(string $today, int $limit): array
    {
        return Db::get()->all('SELECT * FROM programs WHERE meeting_date >= :d ORDER BY meeting_date LIMIT ' . $limit, ['d' => $today]);
    }

    /** The program before this date, whatever its status. */
    public static function previous(string $ymd): ?array
    {
        return Db::get()->one('SELECT * FROM programs WHERE meeting_date < :d ORDER BY meeting_date DESC LIMIT 1', ['d' => $ymd]);
    }

    public static function find(int $id): ?array
    {
        return Db::get()->one('SELECT * FROM programs WHERE id = :id', ['id' => $id]);
    }

    public static function findByDate(string $ymd): ?array
    {
        return Db::get()->one('SELECT * FROM programs WHERE meeting_date = :d', ['d' => $ymd]);
    }

    /** @return list<array> All programs for the admin list, newest first. */
    public static function all(): array
    {
        return Db::get()->all('SELECT * FROM programs ORDER BY meeting_date DESC');
    }

    /** @return list<array> */
    public static function items(int $programId): array
    {
        return Db::get()->all('SELECT * FROM program_items WHERE program_id = :p ORDER BY position', ['p' => $programId]);
    }

    /** Is $ymd the first Sunday of its month? (Fast Sunday default.) */
    public static function isFirstSunday(string $ymd): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
        return $d !== false && $d->format('N') === '7' && (int) $d->format('j') <= 7;
    }

    /**
     * Standard item list for a new program of the given type.
     * @return list<array{type:string,label:?string,value:?string,book:?string,number:?int,extra:?string}>
     */
    public static function standardItems(string $type): array
    {
        $i = static fn (string $t, ?string $label = null, ?string $value = null) =>
            ['type' => $t, 'label' => $label, 'value' => $value, 'book' => null, 'number' => null, 'extra' => null];
        $items = [
            $i('hymn', 'Opening Hymn'),
            $i('prayer', 'Invocation'),
            $i('business', 'Ward Business'),
            $i('hymn', 'Sacrament Hymn'),
            $i('sacrament', 'Administration of the Sacrament'),
            $i('recitation', Settings::get('recitation_title')),
        ];
        if ($type === 'fast') {
            $items[] = $i('testimonies', 'Bearing of Testimonies', Settings::get('testimony_line'));
        } else {
            $items[] = $i('speaker', 'Speaker');
            $items[] = $i('speaker', 'Speaker');
            $items[] = $i('hymn', 'Intermediate Hymn');
            $items[] = $i('speaker', 'Speaker');
        }
        $items[] = $i('hymn', 'Closing Hymn');
        $items[] = $i('prayer', 'Benediction');
        return $items;
    }

    /** Create a program; returns its id. Throws DomainException if the date is taken. */
    public static function create(string $ymd, string $type, int $userId, ?int $copyFromId = null): int
    {
        if (!self::validDate($ymd)) {
            throw new \DomainException('Choose a valid date.');
        }
        if (self::findByDate($ymd)) {
            throw new \DomainException('date_taken');
        }
        $type = isset(self::TYPES[$type]) ? $type : 'regular';
        return Db::get()->transaction(static function (Db $db) use ($ymd, $type, $userId, $copyFromId) {
            $now = Clock::utc();
            $source = $copyFromId ? self::find($copyFromId) : null;
            $id = $db->insert('programs', [
                'meeting_date' => $ymd, 'type' => $type, 'status' => 'draft',
                'presiding' => $source['presiding'] ?? null, 'conducting' => $source['conducting'] ?? null,
                'announce_placement' => $source['announce_placement'] ?? 'newpage',
                'created_by' => $userId, 'updated_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $items = $source ? self::items((int) $source['id']) : self::standardItems($type);
            self::saveItems($id, $items);
            if ($source) {
                Announcements::copyAll((int) $source['id'], $id);
            }
            return $id;
        });
    }

    /** Replace a program's items with the given ordered list. */
    public static function saveItems(int $programId, array $items): void
    {
        $db = Db::get();
        $db->delete('program_items', 'program_id = :p', ['p' => $programId]);
        $pos = 0;
        foreach ($items as $it) {
            $type = (string) ($it['type'] ?? '');
            if (!isset(self::ITEM_TYPES[$type])) {
                continue;
            }
            $book = in_array($it['book'] ?? null, ['1985', 'hfhc'], true) ? $it['book'] : null;
            $num = isset($it['number']) && is_numeric($it['number']) ? max(0, min(9999, (int) $it['number'])) : null;
            $db->insert('program_items', [
                'program_id' => $programId, 'position' => ++$pos, 'type' => $type,
                'label' => self::clip($it['label'] ?? null, 160), 'value' => self::clip($it['value'] ?? null, 255),
                'book' => $type === 'hymn' ? $book : null, 'number' => $type === 'hymn' ? $num : null,
                'extra' => self::clip($it['extra'] ?? null, 255),
            ]);
            if ($pos >= 60) {
                break; // a sensible limit for one meeting
            }
        }
    }

    public static function update(int $id, array $fields, int $userId): void
    {
        $allowed = array_intersect_key($fields, array_flip([
            'meeting_date', 'type', 'heading_ward', 'heading_church', 'presiding', 'conducting', 'announce_placement', 'background',
        ]));
        $allowed['updated_by'] = $userId;
        $allowed['updated_at'] = Clock::utc();
        Db::get()->update('programs', $allowed, 'id = :id', ['id' => $id]);
    }

    public static function setStatus(int $id, string $status, int $userId): void
    {
        $data = ['status' => $status, 'updated_by' => $userId, 'updated_at' => Clock::utc()];
        if ($status === 'published') {
            $data['published_by'] = $userId;
            $data['published_at'] = Clock::utc();
        }
        Db::get()->update('programs', $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        Announcements::deleteAllFor($id);
        Db::get()->delete('programs', 'id = :id', ['id' => $id]);
    }

    public static function validDate(string $ymd): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
        return $d !== false && $d->format('Y-m-d') === $ymd && $ymd >= self::FIRST_DATE && $ymd <= self::LAST_DATE;
    }

    /** The heading lines for a program (per-program override or site default). @return array{0:string,1:string} */
    public static function heading(array $p): array
    {
        return [
            ($p['heading_ward'] ?? '') !== '' ? $p['heading_ward'] : Settings::get('ward_name'),
            ($p['heading_church'] ?? '') !== '' ? $p['heading_church'] : Settings::get('church_name'),
        ];
    }

    /** PDF file name, e.g. 2026.12.13-Sacrament-Meeting-Program.pdf */
    public static function pdfName(array $p): string
    {
        return str_replace('-', '.', $p['meeting_date']) . '-Sacrament-Meeting-Program.pdf';
    }

    /**
     * The background for a program: its chosen one, else a stable pick by date
     * (so the page and its PDF always match).
     */
    public static function backgroundFor(array $p): ?array
    {
        $all = Backgrounds::enabled();
        if (!$all) {
            return null;
        }
        foreach ($all as $bg) {
            if ($bg['name'] === ($p['background'] ?? null)) {
                return $bg;
            }
        }
        return $all[crc32($p['meeting_date']) % count($all)];
    }

    private static function clip(mixed $v, int $max): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v));
        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
