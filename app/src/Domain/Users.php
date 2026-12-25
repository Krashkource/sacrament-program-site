<?php
declare(strict_types=1);

namespace SPM\Domain;

use SPM\Auth\Roles;
use SPM\Core\Clock;
use SPM\Core\Db;
use SPM\Core\Session;

/**
 * Account management. Level rules are enforced here as well as in the screens:
 *  - nobody manages an account at or above their own level,
 *  - there is exactly one Owner; ownership can only be transferred.
 */
final class Users
{
    /** @return list<array> */
    public static function all(): array
    {
        return Db::get()->all('SELECT * FROM users ORDER BY level DESC, name');
    }

    public static function find(int $id): ?array
    {
        return Db::get()->one('SELECT * FROM users WHERE id = :id', ['id' => $id]);
    }

    /** A valid, lowercase email that no other account uses. */
    public static function cleanEmail(string $email, int $exceptId = 0): string
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException('Enter a valid email address.');
        }
        if (Db::get()->one('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => $exceptId])) {
            throw new \DomainException('Another account already uses that email.');
        }
        return $email;
    }

    private static function requireManageable(int $id, array $actor): void
    {
        $u = self::find($id) ?? throw new \DomainException('Account not found.');
        if (!Roles::canManage((int) $actor['level'], (int) $u['level'])) {
            throw new \DomainException('You cannot reset that account.');
        }
    }

    public static function create(string $name, string $email, int $level, string $tempPassword, int $actorLevel): int
    {
        $email = self::cleanEmail($email);
        if (!Roles::canManage($actorLevel, $level)) {
            throw new \DomainException('You cannot create an account at that level.');
        }
        $now = Clock::utc();
        return Db::get()->insert('users', [
            'name' => mb_substr(trim($name), 0, 120), 'email' => $email, 'password_hash' => password_hash($tempPassword, PASSWORD_DEFAULT),
            'level' => $level, 'active' => 1, 'must_change_password' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** The Owner account created by the installer. */
    public static function createOwner(string $name, string $email, string $password): int
    {
        $now = Clock::utc();
        return Db::get()->insert('users', [
            'name' => mb_substr(trim($name), 0, 120), 'email' => mb_strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'level' => Roles::OWNER, 'active' => 1,
            'must_change_password' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public static function update(int $id, string $name, string $email, int $level, bool $active, array $actor): void
    {
        $u = self::find($id) ?? throw new \DomainException('Account not found.');
        $actorLevel = (int) $actor['level'];
        if (!Roles::canManage($actorLevel, (int) $u['level']) || !Roles::canManage($actorLevel, $level)) {
            throw new \DomainException('You cannot change that account.');
        }
        $email = self::cleanEmail($email, $id);
        Db::get()->update('users', [
            'name' => mb_substr(trim($name), 0, 120), 'email' => $email, 'level' => $level, 'active' => $active ? 1 : 0,
            'updated_at' => Clock::utc(),
        ], 'id = :id', ['id' => $id]);
        if (!$active || $level !== (int) $u['level']) {
            Session::endAllFor($id);
        }
    }

    /** Set a temporary password the person must change at next sign-in. */
    public static function resetPassword(int $id, string $tempPassword, array $actor): void
    {
        self::requireManageable($id, $actor);
        Db::get()->update('users', ['password_hash' => password_hash($tempPassword, PASSWORD_DEFAULT), 'must_change_password' => 1,
            'updated_at' => Clock::utc()], 'id = :id', ['id' => $id]);
        Session::endAllFor($id);
    }

    /** Clear someone's MFA so they set it up again at next sign-in. */
    public static function resetMfa(int $id, array $actor): void
    {
        self::requireManageable($id, $actor);
        self::clearMfa($id);
    }

    /** Remove the second step and recovery codes, and sign the account out everywhere. */
    public static function clearMfa(int $id): void
    {
        $db = Db::get();
        $db->update('users', ['mfa_method' => null, 'mfa_secret' => null, 'mfa_confirmed_at' => null, 'totp_last_step' => null,
            'updated_at' => Clock::utc()], 'id = :id', ['id' => $id]);
        $db->delete('recovery_codes', 'user_id = :u', ['u' => $id]);
        Session::endAllFor($id);
    }

    public static function changeOwnPassword(int $id, string $newPassword): void
    {
        Db::get()->update('users', ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'must_change_password' => 0,
            'updated_at' => Clock::utc()], 'id = :id', ['id' => $id]);
    }

    /** Hand ownership to another active account; the current Owner becomes an Administrator. */
    public static function transferOwnership(int $fromId, int $toId): void
    {
        $to = self::find($toId);
        if (!$to || !(int) $to['active'] || $toId === $fromId || empty($to['mfa_confirmed_at'])) {
            throw new \DomainException('Choose an active account that has finished setting up MFA.');
        }
        Db::get()->transaction(static function (Db $db) use ($fromId, $toId) {
            $db->update('users', ['level' => Roles::ADMIN, 'updated_at' => Clock::utc()], 'id = :id', ['id' => $fromId]);
            $db->update('users', ['level' => Roles::OWNER, 'updated_at' => Clock::utc()], 'id = :id', ['id' => $toId]);
        });
    }

    /** A readable random temporary password, e.g. "maple-river-4821-stone". */
    public static function tempPassword(): string
    {
        $words = ['maple', 'river', 'stone', 'cedar', 'harbor', 'meadow', 'summit', 'willow', 'canyon', 'prairie', 'aspen',
            'granite', 'orchard', 'beacon', 'juniper', 'lantern', 'valley', 'timber', 'quartz', 'falcon'];
        return $words[random_int(0, 19)] . '-' . $words[random_int(0, 19)] . '-' . random_int(1000, 9999) . '-' . $words[random_int(0, 19)];
    }
}
