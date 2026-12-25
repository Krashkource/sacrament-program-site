<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Site settings stored in the `settings` table, with defaults.
 */
final class Settings
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** Defaults for every setting the application reads. */
    public const DEFAULTS = [
        'site_url' => '',                 // public address, e.g. https://example.org/ (used for QR codes)
        'site_title' => 'Sacrament Meeting Programs',
        'ward_name' => 'Our Ward',
        'church_name' => 'The Church of Jesus Christ of Latter-day Saints',
        'meeting_time' => 'Sacrament Begins Sundays at 12:00 PM',
        'address' => '',
        'map_url' => '',              // built from the address when empty
        'disclaimer' => 'This website is maintained by members of the {ward} and is not an official website of The Church of Jesus Christ of Latter-day Saints. For official Church information, visit ChurchofJesusChrist.org.',
        'print_disclaimer' => 'Not an official Church publication. Visit ChurchofJesusChrist.org.',
        'recitation_title' => 'The Family: A Proclamation to the World',
        'testimony_line' => 'Ward members and guests are invited to share their testimonies.',
        'timezone' => Clock::DEFAULT_ZONE,
        'unit_type' => 'ward',              // ward | branch (local unit)
        'parent_type' => 'stake',           // stake | district (a district has only branches)
        'show_missionaries' => '1',
        'show_leadership' => '1',
        'show_past_programs' => '1',
        'countdown_seconds' => '10',
        'mail_method' => 'php',             // php | smtp
        'mail_from' => '',
        'mail_from_name' => 'Sacrament Programs',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_secure' => 'tls',             // tls | ssl | none
        'smtp_user' => '',
        'smtp_pass_enc' => '',
        'mail_tested' => '0',
        'level_name_4' => 'Owner',
        'level_name_3' => 'Administrator',
        'level_name_2' => 'Bishopric',
        'level_name_1' => 'Program Helper',
        'copyright_name' => '', // the site Owner's name, shown on the About page (historic key name)
        'schema_version' => '0',
        'background_set' => '0',           // which built-in background set this site has registered
    ];

    public static function get(string $name, ?string $default = null): string
    {
        self::load();
        return self::$cache[$name] ?? $default ?? (self::DEFAULTS[$name] ?? '');
    }

    /** The disclaimer with the ward name filled in. */
    public static function disclaimer(): string
    {
        return str_replace('{ward}', self::get('ward_name'), self::get('disclaimer'));
    }

    /** Google Maps link for the meeting address (the stored link, or one built from the address). */
    public static function mapUrl(): string
    {
        $url = self::get('map_url');
        if ($url !== '' && preg_match('#^https://#', $url)) {
            return $url;
        }
        $addr = self::get('address');
        return $addr === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($addr);
    }

    public static function bool(string $name): bool
    {
        return self::get($name) === '1';
    }

    public static function set(string $name, string $value): void
    {
        $db = Db::get();
        $now = Clock::utc();
        $n = $db->update('settings', ['value' => $value, 'updated_at' => $now], 'name = :n', ['n' => $name]);
        if ($n === 0 && $db->value('SELECT COUNT(*) FROM settings WHERE name = :n', ['n' => $name]) == 0) {
            $db->insert('settings', ['name' => $name, 'value' => $value, 'updated_at' => $now]);
        }
        self::load();
        self::$cache[$name] = $value;
    }

    /** Forget cached values (tests). */
    public static function reset(): void
    {
        self::$cache = null;
    }

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }
        self::$cache = [];
        try {
            foreach (Db::get()->all('SELECT name, value FROM settings') as $row) {
                self::$cache[$row['name']] = (string) $row['value'];
            }
        } catch (\Throwable) {
            // Not installed yet: defaults apply.
        }
    }
}
