<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Core\Db;
use SPM\Core\Settings;

/**
 * Background images.
 *
 * Built-in images live in public/assets/backgrounds (<name>.jpg for screens, <name>-print.jpg
 * for letter-size PDFs). Uploaded images are processed into the same two versions and stored
 * in storage/backgrounds, served through the application.
 */
final class Backgrounds
{
    public const SCREEN = [2560, 1600];
    public const PRINT = [2550, 3300];

    public const BUILT_IN = [
        'temple-sunrise' => 'Temple at sunrise',
        'temple-spire-evening' => 'Spire at evening',
        'mountain-dawn' => 'Mountains at dawn',
        'scriptures-light' => 'Open scriptures',
        'olive-branch' => 'Olive branches',
        'wheat-sunset' => 'Wheat at sunset',
        'meetinghouse-spring' => 'Meetinghouse in spring',
    ];
    /**
     * How wide screens frame built-in pictures whose subject reaches the top edge: [position, size].
     * The evening spire is enlarged and moved right so its top is clear of the title and the panel.
     */
    private const FRAMING = [
        'temple-sunrise' => ['center top', 'cover'],
        'temple-spire-evening' => ['left top', '140% auto'],
        'meetinghouse-spring' => ['center top', 'cover'],
    ];
    /** Raise this when BUILT_IN changes, so existing sites register the new set by themselves. */
    public const SET_VERSION = '2';

    public static function storageDir(): string
    {
        return SPM_ROOT . '/storage/backgrounds';
    }

    /** @return list<array> */
    public static function all(): array
    {
        self::sync();
        return Db::get()->all('SELECT * FROM backgrounds ORDER BY sort, id');
    }

    public static function findUpload(string $name): ?array
    {
        return Db::get()->one("SELECT * FROM backgrounds WHERE name = :n AND source = 'upload'", ['n' => $name]);
    }

    /** @return list<array> */
    public static function enabled(): array
    {
        static $cache = null;
        self::sync();
        return $cache ??= Db::get()->all('SELECT * FROM backgrounds WHERE enabled = 1 ORDER BY sort, id');
    }

    /** Path on disk of the screen or print version. */
    public static function path(array $bg, bool $print = false): string
    {
        $suffix = $print ? '-print.jpg' : '.jpg';
        return match ($bg['source']) {
            'builtin' => SPM_ROOT . '/public/assets/backgrounds/' . $bg['name'] . $suffix,
            default => self::storageDir() . '/' . $bg['name'] . $suffix,
        };
    }

    /** CSS [background-position, background-size] that keep the subject in view on wide screens. */
    public static function framing(array $bg): array
    {
        return ($bg['source'] === 'builtin' ? self::FRAMING[$bg['name']] ?? null : null) ?? ['center', 'cover'];
    }

    /** Public URL of the landscape (screen) version, or the portrait (print) version. */
    public static function url(array $bg, bool $print = false): string
    {
        $file = $bg['name'] . ($print ? '-print' : '') . '.jpg';
        return $bg['source'] === 'builtin' ? asset('backgrounds/' . $file) : url('/bg/' . $file);
    }

    /**
     * After an upgrade that changed the built-in set: add new images (switched on) and drop
     * built-in ones that no longer exist. Other images keep their on/off choice; uploads are untouched.
     */
    private static function sync(): void
    {
        if (Settings::get('background_set') === self::SET_VERSION) {
            return;
        }
        $db = Db::get();
        foreach ($db->all("SELECT id, name FROM backgrounds WHERE source <> 'upload'") as $row) {
            if (!isset(self::BUILT_IN[$row['name']])) {
                $db->delete('backgrounds', 'id = :id', ['id' => $row['id']]);
            }
        }
        self::addMissing($db);
        Settings::set('background_set', self::SET_VERSION);
    }

    private static function addMissing(Db $db): void
    {
        $sort = 0;
        foreach (self::BUILT_IN as $name => $label) {
            if (!$db->one('SELECT id FROM backgrounds WHERE name = :n', ['n' => $name])) {
                $db->insert('backgrounds', ['name' => $name, 'label' => $label, 'source' => 'builtin', 'enabled' => 1, 'sort' => $sort]);
            }
            $sort += 10;
        }
    }

    /** Register the built-in set (installer, and "restore built-in set"). */
    public static function seed(): void
    {
        self::sync();
        $db = Db::get();
        self::addMissing($db);
        $db->update('backgrounds', ['enabled' => 1], 'source = :s', ['s' => 'builtin']);
    }

    /** Process an upload into screen and print versions. Returns the new background's name. */
    public static function upload(array $upload, string $label): string
    {
        $loaded = Images::load($upload);
        $name = 'custom-' . bin2hex(random_bytes(6));
        $dir = self::storageDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $screen = Images::cover($loaded['img'], ...self::SCREEN);
        $print = Images::cover($loaded['img'], ...self::PRINT);
        imagejpeg($screen, "$dir/$name.jpg", 84);
        imagejpeg($print, "$dir/$name-print.jpg", 84);
        @unlink((string) $upload['tmp_name']);
        $db = Db::get();
        $sort = (int) $db->value('SELECT COALESCE(MAX(sort), 0) FROM backgrounds') + 10;
        $db->insert('backgrounds', ['name' => $name, 'label' => mb_substr($label ?: 'Uploaded image', 0, 120), 'source' => 'upload', 'enabled' => 1, 'sort' => $sort]);
        return $name;
    }

    public static function setEnabled(int $id, bool $on): void
    {
        Db::get()->update('backgrounds', ['enabled' => $on ? 1 : 0], 'id = :id', ['id' => $id]);
    }

    /** Delete an uploaded background (built-in ones can only be switched off). */
    public static function delete(int $id): void
    {
        $bg = Db::get()->one('SELECT * FROM backgrounds WHERE id = :id', ['id' => $id]);
        if (!$bg || $bg['source'] !== 'upload') {
            return;
        }
        @unlink(self::path($bg));
        @unlink(self::path($bg, true));
        foreach (glob(SPM_ROOT . '/storage/cache/wash-' . $bg['name'] . '*') ?: [] as $f) {
            @unlink($f);
        }
        Db::get()->delete('backgrounds', 'id = :id', ['id' => $id]);
    }

    /** Faded print version for PDFs (cached). Returns a file path, or null. */
    public static function washedPrint(array $bg, float $amount = 0.68): ?string
    {
        $src = self::path($bg, true);
        if (!is_file($src)) {
            return null;
        }
        $cache = SPM_ROOT . '/storage/cache/wash-' . $bg['name'] . '-' . (int) ($amount * 100) . '-' . filemtime($src) . '.jpg';
        if (!is_file($cache)) {
            $img = @imagecreatefromjpeg($src);
            if (!$img) {
                return null;
            }
            $img = Images::fit($img, 1700); // ~200 dpi on letter paper keeps PDFs small
            $washed = Images::wash($img, $amount);
            if (!is_dir(dirname($cache))) {
                mkdir(dirname($cache), 0750, true);
            }
            imagejpeg($washed, $cache, 80);
        }
        return $cache;
    }
}
