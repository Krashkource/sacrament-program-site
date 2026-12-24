<?php
declare(strict_types=1);

namespace SPM\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The current date and time in the site's time zone (default America/Denver).
 *
 * The server clock's zone is never used for "what day is it", so "Monday at midnight"
 * means midnight where the ward meets. Tests can freeze the clock with Clock::freeze().
 */
final class Clock
{
    private static ?DateTimeImmutable $frozen = null;

    public static function zone(): DateTimeZone
    {
        $name = Settings::get('timezone', 'America/Denver');
        try {
            return new DateTimeZone($name);
        } catch (\Exception) {
            return new DateTimeZone('America/Denver');
        }
    }

    public static function now(): DateTimeImmutable
    {
        $now = self::$frozen ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $now->setTimezone(self::zone());
    }

    /** Today's date in the site time zone, "Y-m-d". */
    public static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    /** UTC timestamp string for storage. */
    public static function utc(): string
    {
        return (self::$frozen ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** Freeze time for tests ("2026-12-20 10:00" in the site zone), or null to unfreeze. */
    public static function freeze(?string $local): void
    {
        self::$frozen = $local === null ? null
            : (new DateTimeImmutable($local, self::zone()))->setTimezone(new DateTimeZone('UTC'));
    }

    /** Format a stored UTC datetime for display in the site zone. */
    public static function display(?string $utc, string $format = 'M j, Y g:i A'): string
    {
        if (!$utc) {
            return '';
        }
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(self::zone())->format($format);
    }
}
