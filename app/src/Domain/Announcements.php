<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Clock;
use SPM\Core\Db;

/**
 * Announcements: any number per program, each a title, cleaned formatted text,
 * and up to one photo (stored in storage/uploads, served through the application).
 *
 * "Show until" repeats an announcement automatically on later programs up to that date.
 */
final class Announcements
{
    public static function uploadsDir(): string
    {
        return SPM_ROOT . '/storage/uploads';
    }

    /** @return list<array> */
    public static function forProgram(int $programId): array
    {
        return Db::get()->all('SELECT * FROM announcements WHERE program_id = :p ORDER BY position, id', ['p' => $programId]);
    }

    /**
     * Announcements shown on a program: its own, plus repeating ones from earlier
     * published programs whose "show until" date covers this program's date.
     * @return list<array>
     */
    public static function shownOn(array $program): array
    {
        $own = self::forProgram((int) $program['id']);
        $repeating = Db::get()->all(
            'SELECT a.* FROM announcements a JOIN programs p ON p.id = a.program_id
             WHERE p.status = :pub AND a.show_until IS NOT NULL AND a.show_until >= :d AND p.meeting_date < :d2 AND a.program_id <> :pid
             ORDER BY p.meeting_date, a.position',
            ['d' => $program['meeting_date'], 'd2' => $program['meeting_date'], 'pid' => $program['id'], 'pub' => 'published']
        );
        $titles = array_map(static fn ($a) => mb_strtolower($a['title']), $own);
        foreach ($repeating as $r) {
            if (!in_array(mb_strtolower($r['title']), $titles, true)) {
                $r['repeated'] = true;
                $own[] = $r;
                $titles[] = mb_strtolower($r['title']);
            }
        }
        return $own;
    }

    public static function find(int $id): ?array
    {
        return Db::get()->one('SELECT * FROM announcements WHERE id = :id', ['id' => $id]);
    }

    public static function create(int $programId, string $title, string $html, ?string $showUntil): int
    {
        $db = Db::get();
        $pos = (int) $db->value('SELECT COALESCE(MAX(position), 0) FROM announcements WHERE program_id = :p', ['p' => $programId]) + 1;
        $now = Clock::utc();
        return $db->insert('announcements', [
            'program_id' => $programId, 'position' => $pos, 'title' => mb_substr($title, 0, 200),
            'body_html' => HtmlSanitizer::clean($html), 'show_until' => $showUntil, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public static function update(int $id, string $title, string $html, ?string $showUntil, ?string $photoAlt): void
    {
        $clean = strlen($html) > 200_000 ? null : HtmlSanitizer::clean($html);
        if ($clean === null || strlen($clean) > 60_000) {
            throw new \DomainException('That announcement is too long. Shorten the text and save again.');
        }
        Db::get()->update('announcements', [
            'title' => mb_substr($title, 0, 200), 'body_html' => $clean,
            'show_until' => $showUntil, 'photo_alt' => $photoAlt === null ? null : mb_substr($photoAlt, 0, 255),
            'updated_at' => Clock::utc(),
        ], 'id = :id', ['id' => $id]);
    }

    /** Process and attach a photo (replacing any previous one). */
    public static function attachPhoto(int $id, array $upload, ?int $userId): void
    {
        $loaded = Images::load($upload);
        $img = Images::fit($loaded['img'], Images::PHOTO_MAX_EDGE);
        $file = Images::save($img, self::uploadsDir(), $loaded['type']);
        @unlink((string) $upload['tmp_name']);
        $a = self::find($id);
        if ($a && $a['photo']) {
            self::removeFile($a['photo']);
        }
        $db = Db::get();
        $db->update('announcements', ['photo' => $file, 'updated_at' => Clock::utc()], 'id = :id', ['id' => $id]);
        $path = self::uploadsDir() . '/' . $file;
        $db->insert('media', [
            'file' => $file, 'kind' => 'photo', 'bytes' => (int) filesize($path), 'width' => imagesx($img),
            'height' => imagesy($img), 'uploaded_by' => $userId, 'created_at' => Clock::utc(),
        ]);
    }

    public static function removePhoto(int $id): void
    {
        $a = self::find($id);
        if ($a && $a['photo']) {
            self::removeFile($a['photo']);
            Db::get()->update('announcements', ['photo' => null, 'photo_alt' => null], 'id = :id', ['id' => $id]);
        }
    }

    public static function delete(int $id): void
    {
        self::removePhoto($id);
        Db::get()->delete('announcements', 'id = :id', ['id' => $id]);
    }

    public static function deleteAllFor(int $programId): void
    {
        foreach (self::forProgram($programId) as $a) {
            self::delete((int) $a['id']);
        }
    }

    /** Copy announcements (with their photos) from one program to another. */
    public static function copyAll(int $fromProgram, int $toProgram): void
    {
        $db = Db::get();
        foreach (self::forProgram($fromProgram) as $a) {
            $photo = null;
            if ($a['photo'] && is_file(self::uploadsDir() . '/' . $a['photo'])) {
                $ext = pathinfo($a['photo'], PATHINFO_EXTENSION);
                $photo = bin2hex(random_bytes(12)) . '.' . $ext;
                copy(self::uploadsDir() . '/' . $a['photo'], self::uploadsDir() . '/' . $photo);
                $db->insert('media', ['file' => $photo, 'kind' => 'photo', 'bytes' => (int) filesize(self::uploadsDir() . '/' . $photo),
                    'width' => 0, 'height' => 0, 'uploaded_by' => null, 'created_at' => Clock::utc()]);
            }
            $now = Clock::utc();
            $db->insert('announcements', [
                'program_id' => $toProgram, 'position' => $a['position'], 'title' => $a['title'], 'body_html' => $a['body_html'],
                'photo' => $photo, 'photo_alt' => $a['photo_alt'], 'show_until' => null, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public static function move(int $id, int $direction): void
    {
        $a = self::find($id);
        if (!$a) {
            return;
        }
        $list = self::forProgram((int) $a['program_id']);
        $ids = array_map(static fn ($r) => (int) $r['id'], $list);
        $i = array_search($id, $ids, true);
        $j = $i + ($direction < 0 ? -1 : 1);
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $aid) {
            Db::get()->update('announcements', ['position' => $pos + 1], 'id = :id', ['id' => $aid]);
        }
    }

    private static function removeFile(string $file): void
    {
        if (preg_match('/^[a-f0-9]{24}\.(jpg|png)$/', $file)) {
            @unlink(self::uploadsDir() . '/' . $file);
            Db::get()->delete('media', 'file = :f', ['f' => $file]);
        }
    }

    /** Delete upload files that nothing refers to any more (routine cleanup). Returns count. */
    public static function cleanupOrphans(): int
    {
        $db = Db::get();
        $used = array_flip(array_column($db->all('SELECT photo FROM announcements WHERE photo IS NOT NULL'), 'photo'));
        $n = 0;
        foreach (glob(self::uploadsDir() . '/*.{jpg,png}', GLOB_BRACE) ?: [] as $path) {
            $f = basename($path);
            if (!isset($used[$f]) && filemtime($path) < time() - 3600) {
                @unlink($path);
                $db->delete('media', 'file = :f', ['f' => $f]);
                $n++;
            }
        }
        return $n;
    }
}
