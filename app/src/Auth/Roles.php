<?php
declare(strict_types=1);

namespace SPM\Auth;

use SPM\Core\Settings;

/**
 * User levels and what each may do.
 *
 * Levels are numbers so that "at least Bishopric" is a simple comparison.
 * Display names are settings, so "Program Helper" can be renamed without code changes.
 */
final class Roles
{
    public const OWNER = 4;
    public const ADMIN = 3;
    public const BISHOPRIC = 2;
    public const HELPER = 1;

    /** Minimum level for each permission (see the specification's permission table). */
    public const PERMISSIONS = [
        'programs.edit' => self::HELPER,
        'announcements.edit' => self::HELPER,
        'programs.publish' => self::BISHOPRIC,
        'programs.delete' => self::BISHOPRIC,
        'people.manage' => self::BISHOPRIC,      // missionaries and leadership
        'qr.export' => self::BISHOPRIC,
        'audit.view' => self::BISHOPRIC,
        'settings.site' => self::ADMIN,          // site text, recitation, switches, past programs
        'backgrounds.manage' => self::ADMIN,
        'email.manage' => self::ADMIN,
        'users.manage' => self::ADMIN,           // create accounts, reset lower levels
        'users.manage_admins' => self::OWNER,
        'settings.technical' => self::OWNER,     // level names, callings list, hymn list, version list
        'ownership.transfer' => self::OWNER,
    ];

    /** @return array<int,string> level => display name, highest first */
    public static function all(): array
    {
        return [
            self::OWNER => self::name(self::OWNER),
            self::ADMIN => self::name(self::ADMIN),
            self::BISHOPRIC => self::name(self::BISHOPRIC),
            self::HELPER => self::name(self::HELPER),
        ];
    }

    public static function name(int $level): string
    {
        return Settings::get('level_name_' . $level);
    }

    public static function allows(int $level, string $permission): bool
    {
        $min = self::PERMISSIONS[$permission] ?? null;
        if ($min === null) {
            throw new \InvalidArgumentException("Unknown permission $permission");
        }
        return $level >= $min;
    }

    /**
     * May $actorLevel create or manage an account at $targetLevel?
     * Rule: nobody manages an account at or above their own level; the Owner manages everyone else.
     */
    public static function canManage(int $actorLevel, int $targetLevel): bool
    {
        if ($actorLevel === self::OWNER) {
            return $targetLevel < self::OWNER;
        }
        if ($actorLevel === self::ADMIN) {
            return $targetLevel < self::ADMIN;
        }
        return false;
    }

    /** Levels the actor may assign to accounts they manage. @return array<int,string> */
    public static function assignable(int $actorLevel): array
    {
        return array_filter(self::all(), static fn ($lvl) => self::canManage($actorLevel, $lvl), ARRAY_FILTER_USE_KEY);
    }
}
