<?php
declare(strict_types=1);

namespace SPM\Install;

/**
 * Security-support policy for PHP and the database server.
 *
 * Rule: always a security-supported version, latest recommended.
 * Update the dates below as new versions are released (see docs/developer-guide.md).
 * Sources: php.net/supported-versions, mariadb.org release announcements, MySQL lifecycle policy.
 * Last reviewed: 2026-12-18.
 */
final class Versions
{
    /** PHP branch => [active support until, security support until] */
    public const PHP = [
        '8.2' => ['2024-12-31', '2026-12-31'],
        '8.3' => ['2025-12-31', '2027-12-31'],
        '8.4' => ['2026-12-31', '2028-12-31'],
        '8.5' => ['2027-12-31', '2029-12-31'],
        '8.6' => ['2028-12-31', '2030-12-31'],
    ];
    public const PHP_NEWEST = '8.6';

    /** MariaDB long-term series => community maintenance end (approximate month). */
    public const MARIADB_LTS = [
        '10.11' => '2028-02-16',
        '11.4' => '2029-05-29',
        '11.8' => '2028-06-30',
        '12.3' => '2029-06-30',
    ];
    public const MARIADB_NEWEST_LTS = '12.3';

    /** MySQL long-term (LTS) series => end of support (approximate). */
    public const MYSQL_LTS = [
        '8.4' => '2032-04-30',
        '9.7' => '2034-04-30',
    ];
    /** Newest LTS confirmed available; raise to 9.7 once hosts offer it. */
    public const MYSQL_NEWEST_LTS = '8.4';

    /**
     * Check PHP. Returns ['status' => ok|warn|fail, 'message' => string].
     * fail = not in active support (refuse to install); warn = older than the newest release.
     */
    public static function checkPhp(string $version, string $today): array
    {
        $branch = implode('.', array_slice(explode('.', $version), 0, 2));
        $dates = self::PHP[$branch] ?? null;
        if ($dates === null) {
            $isNewer = version_compare($branch, self::PHP_NEWEST, '>');
            return $isNewer
                ? ['status' => 'ok', 'message' => "PHP $version is newer than this list; fine."]
                : ['status' => 'fail', 'message' => "PHP $version is no longer supported. Switch to PHP " . self::PHP_NEWEST . ' in your hosting panel.'];
        }
        [$active, $security] = $dates;
        if ($today > $active) {
            $msg = $today > $security ? 'receives no security fixes any more' : 'is in security-fixes-only mode (until ' . $security . ')';
            return ['status' => 'fail', 'message' => "PHP $version $msg. Switch to PHP " . self::PHP_NEWEST . ' in your hosting panel.'];
        }
        if (version_compare($branch, self::PHP_NEWEST, '<')) {
            return ['status' => 'warn', 'message' => "PHP $version is supported, but " . self::PHP_NEWEST . ' is newer and recommended.'];
        }
        return ['status' => 'ok', 'message' => "PHP $version is current."];
    }

    /** Check the database server version string (e.g. "12.3.2-MariaDB-log" or "8.4.3"). */
    public static function checkDatabase(string $serverVersion, string $today): array
    {
        // Some MariaDB servers report "5.5.5-10.11.6-MariaDB" for old-client compatibility.
        $serverVersion = preg_replace('/^5\.5\.5-/', '', $serverVersion);
        if (stripos($serverVersion, 'mariadb') !== false) {
            preg_match('/(\d+)\.(\d+)/', $serverVersion, $m);
            $series = ($m[1] ?? '0') . '.' . ($m[2] ?? '0');
            $end = self::MARIADB_LTS[$series] ?? null;
            if ($end === null) {
                return ['status' => 'fail', 'message' => "MariaDB $series is not a supported long-term release. Use MariaDB " . self::MARIADB_NEWEST_LTS . ' LTS.'];
            }
            if ($today > $end) {
                return ['status' => 'fail', 'message' => "MariaDB $series reached end of life on $end. Use MariaDB " . self::MARIADB_NEWEST_LTS . ' LTS.'];
            }
            if (version_compare($series, self::MARIADB_NEWEST_LTS, '<')) {
                return ['status' => 'warn', 'message' => "MariaDB $series is supported until $end; " . self::MARIADB_NEWEST_LTS . ' LTS is newer and recommended.'];
            }
            return ['status' => 'ok', 'message' => "MariaDB $series LTS is current."];
        }
        preg_match('/(\d+)\.(\d+)/', $serverVersion, $m);
        $series = ($m[1] ?? '0') . '.' . ($m[2] ?? '0');
        $end = self::MYSQL_LTS[$series] ?? null;
        if ($end === null) {
            return ['status' => 'fail', 'message' => "MySQL $series is not a supported long-term release (use MySQL 8.4 LTS or 9.7 LTS)."];
        }
        if ($today > $end) {
            return ['status' => 'fail', 'message' => "MySQL $series is past end of support."];
        }
        if (version_compare($series, self::MYSQL_NEWEST_LTS, '<')) {
            return ['status' => 'warn', 'message' => "MySQL $series LTS is supported; " . self::MYSQL_NEWEST_LTS . ' LTS is newer.'];
        }
        return ['status' => 'ok', 'message' => "MySQL $series LTS is current."];
    }

    /** Days until PHP security support ends for this version (for the dashboard warning), or null. */
    public static function phpDaysLeft(string $version, string $today): ?int
    {
        $branch = implode('.', array_slice(explode('.', $version), 0, 2));
        $end = self::PHP[$branch][1] ?? null;
        return $end ? (int) ((strtotime($end) - strtotime($today)) / 86400) : null;
    }
}
