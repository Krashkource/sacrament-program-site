<?php
declare(strict_types=1);

namespace SPM\Install;

/**
 * The click-through agreement shown by setup.php. The installer will not continue until it is
 * accepted; the acceptance (time, version, name, text hash) is stored in install_record.
 */
final class Agreement
{
    public const VERSION = '2026-12';

    /** @return list<array{0:string,1:string}> heading => text */
    public static function clauses(): array
    {
        return [
            ['Provided as is', 'This software is provided “as is”, without warranty of any kind, express or implied, including fitness for a particular purpose. You use it at your own risk.'],
            ['Not affiliated with the Church', 'This software is not affiliated with, provided by, or endorsed by The Church of Jesus Christ of Latter-day Saints. Sites made with it are not official Church websites and must say so (the site does this for you).'],
            ['Noncommercial use only', 'This software is licensed under the PolyForm Noncommercial License 1.0.0. It may not be used for any commercial purpose. Charging for installation, setup, hosting, customization or support of this software is commercial use and is not permitted. Volunteers may help congregations free of charge.'],
            ['Your responsibilities', 'You are responsible for installing and running this software securely: keeping PHP, the database and this software up to date, protecting passwords, and following your host’s rules. You are responsible for the personal information you put on the site, including getting consent before publishing names, email addresses or photos, and a parent’s or guardian’s consent for children.'],
            ['Ownership and license', 'This software is the property of its copyright holder. It is licensed, not sold, under the PolyForm Noncommercial License 1.0.0. All rights not expressly granted by that license are reserved.'],
            ['Release of claims', 'To the fullest extent permitted by law, you agree that the authors and contributors are not liable for, and you release them from, any claims, damages or losses arising from your installation or use of this software.'],
            ['Conduct', 'You agree not to harass the authors or contributors of this software.'],
        ];
    }

    /** SHA-256 of the exact text accepted, stored with the acceptance record. */
    public static function hash(): string
    {
        return hash('sha256', self::VERSION . "\n" . json_encode(self::clauses(), JSON_UNESCAPED_UNICODE));
    }
}
