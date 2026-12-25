<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Clock;
use SPM\Core\Db;
use SPM\Core\Settings;

/**
 * Read-only archive of older program PDFs imported by the Owner.
 * Listed with past programs and governed by the same "show past programs" setting.
 */
final class Archive
{
    public static function dir(): string
    {
        return SPM_ROOT . '/storage/archive';
    }

    /** @return list<array> newest first */
    public static function all(): array
    {
        return Db::get()->all('SELECT * FROM archive_pdfs ORDER BY meeting_date DESC, original_name');
    }

    public static function find(string $file): ?array
    {
        return Db::get()->one('SELECT * FROM archive_pdfs WHERE file = :f', ['f' => $file]);
    }

    /**
     * Import real PDF files from a folder, e.g. an older website's folder.
     * Dates come from file names starting with YYYY.MM.DD. Returns the number imported.
     */
    public static function importFolder(string $folder): int
    {
        $n = 0;
        foreach (scandir($folder) ?: [] as $name) {
            $path = $folder . '/' . $name;
            if ($name[0] === '.' || is_link($path) || !is_file($path) || strcasecmp(pathinfo($name, PATHINFO_EXTENSION), 'pdf') !== 0) {
                continue;
            }
            $n += self::importFile($path, $name) ? 1 : 0;
        }
        return $n;
    }

    /** Import one file if its contents are really a PDF. */
    public static function importFile(string $path, string $originalName): bool
    {
        if (!str_contains((string) file_get_contents($path, false, null, 0, 1024), '%PDF-')) {
            return false;
        }
        $date = null;
        if (preg_match('/^(\d{4})\.(\d{1,2})\.(\d{1,2})/', $originalName, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $date = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        $file = bin2hex(random_bytes(10)) . '.pdf';
        if (!is_dir(self::dir())) {
            mkdir(self::dir(), 0750, true);
        }
        if (!copy($path, self::dir() . '/' . $file)) {
            return false;
        }
        Db::get()->insert('archive_pdfs', [
            'meeting_date' => $date, 'file' => $file, 'original_name' => mb_substr(basename($originalName), 0, 200),
            'bytes' => (int) filesize($path), 'created_at' => Clock::utc(),
        ]);
        return true;
    }

    /** May the public see this entry? (Dated in the past; respects the past-programs setting.) */
    public static function isPublic(array $row): bool
    {
        return $row['meeting_date'] && $row['meeting_date'] < Clock::today() && Settings::bool('show_past_programs');
    }

    /** @return list<array> */
    public static function publicList(): array
    {
        return Settings::bool('show_past_programs') ? array_values(array_filter(self::all(), self::isPublic(...))) : [];
    }

    public static function delete(int $id): void
    {
        $row = Db::get()->one('SELECT * FROM archive_pdfs WHERE id = :id', ['id' => $id]);
        if ($row) {
            @unlink(self::dir() . '/' . basename((string) $row['file']));
            Db::get()->delete('archive_pdfs', 'id = :id', ['id' => $id]);
        }
    }
}
