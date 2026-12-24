<?php
declare(strict_types=1);

namespace SPM\Auth;

use SPM\Core\Clock;
use SPM\Core\Crypto;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Session;
use SPM\Mail\Mailer;

/**
 * Sign-in with password + required second factor.
 *
 * Flow: password accepted -> session holds "pending" user -> second factor
 * (authenticator code, emailed code or recovery code) -> signed in.
 * An account without MFA must set it up right after the password step.
 */
final class Auth
{
    public const MAX_EMAIL_FAILURES = 5;   // per 15 minutes
    public const MAX_IP_FAILURES = 20;     // per 15 minutes
    public const WINDOW_MINUTES = 15;
    /** Temporary passwords stop working after this many days. */
    public const TEMP_PASSWORD_DAYS = 7;

    private static ?array $user = null;
    private static bool $loaded = false;

    /** The fully signed-in user, or null. */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            if ($id && !empty($_SESSION['mfa_ok'])) {
                $u = Db::get()->one('SELECT * FROM users WHERE id = :id AND active = 1 AND mfa_confirmed_at IS NOT NULL', ['id' => (int) $id]);
                self::$user = $u ?: null;
            }
        }
        return self::$user;
    }

    public static function level(): int
    {
        return (int) (self::user()['level'] ?? 0);
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        return $u !== null && Roles::allows((int) $u['level'], $permission);
    }

    /** Forget the cached user (after changes, and in tests). */
    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
    }

    /**
     * Count an attempt *before* checking it, so that many simultaneous requests cannot slip past
     * the limit. Returns the attempt's id (pass it to attemptSucceeded), or null when over the limit.
     */
    public static function beginAttempt(string $email, string $ip): ?int
    {
        $id = self::recordAttempt($email, $ip, false);
        if (self::isThrottled($email, $ip, 1)) {
            Db::get()->delete('login_attempts', 'id = :id', ['id' => $id]); // waiting out the lock must not extend it
            return null;
        }
        return $id;
    }

    public static function attemptSucceeded(int $attemptId): void
    {
        Db::get()->update('login_attempts', ['success' => 1], 'id = :id', ['id' => $attemptId]);
    }

    /** Re-check a signed-in person's password, with the same limit as signing in. */
    public static function confirmPassword(array $user, mixed $password, Request $req): bool
    {
        $attempt = self::beginAttempt((string) $user['email'], $req->ip());
        if ($attempt === null || !is_string($password) || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }
        self::attemptSucceeded($attempt);
        return true;
    }

    /** True if this email or address has failed too often recently. $own = attempts already counted for this request. */
    public static function isThrottled(string $email, string $ip, int $own = 0): bool
    {
        $since = gmdate('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        $db = Db::get();
        $byEmail = (int) $db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = :e AND success = 0 AND created_at >= :s',
            ['e' => mb_strtolower($email), 's' => $since]
        );
        $byIp = (int) $db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND success = 0 AND created_at >= :s',
            ['ip' => $ip, 's' => $since]
        );
        return $byEmail - $own >= self::MAX_EMAIL_FAILURES || $byIp - $own >= self::MAX_IP_FAILURES;
    }

    public static function recordAttempt(string $email, string $ip, bool $success): int
    {
        $id = Db::get()->insert('login_attempts', [
            'email' => mb_strtolower(mb_substr($email, 0, 190)), 'ip' => $ip,
            'success' => $success ? 1 : 0, 'created_at' => Clock::utc(),
        ]);
        if (random_int(1, 20) === 1) {
            Db::get()->delete('login_attempts', 'created_at < :c', ['c' => gmdate('Y-m-d H:i:s', time() - 86400 * 30)]);
        }
        return $id;
    }

    /**
     * Step 1: check email + password. On success the user becomes "pending"
     * until the second factor is done. Returns 'ok', 'throttled' or 'invalid'.
     */
    public static function attemptPassword(string $email, string $password, Request $req): string
    {
        $email = mb_strtolower(trim($email));
        $attempt = self::beginAttempt($email, $req->ip());
        if ($attempt === null) {
            return 'throttled';
        }
        $user = Db::get()->one('SELECT * FROM users WHERE email = :e AND active = 1', ['e' => $email]);
        // Do the same amount of work for unknown emails (with this PHP version's own hashing cost),
        // so response time doesn't reveal whether an account exists.
        if ($user === null) {
            password_hash(str_replace("\0", '', $password), PASSWORD_DEFAULT);
            return 'invalid';
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return 'invalid';
        }
        // A temporary password nobody used in time is dead; an administrator can issue a new one.
        if ((int) $user['must_change_password'] === 1
            && $user['updated_at'] < gmdate('Y-m-d H:i:s', time() - self::TEMP_PASSWORD_DAYS * 86400)) {
            return 'invalid';
        }
        self::attemptSucceeded($attempt);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::get()->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $user['id']]);
        }
        self::beginPending((int) $user['id']);
        return 'ok';
    }

    /**
     * Mark a user as having passed the password step. Starts from an empty session, so nothing from
     * someone who used this browser earlier (such as a half-finished setup key) carries over.
     */
    public static function beginPending(int $userId): void
    {
        $_SESSION = [];
        Session::regenerate();
        $_SESSION['_last'] = time();
        $_SESSION['pending_user_id'] = $userId;
        $_SESSION['pending_at'] = time();
        $u = Db::get()->one('SELECT * FROM users WHERE id = :id', ['id' => $userId]);
        $_SESSION['pending_cred'] = $u ? self::credentialStamp($u) : '';
        self::refresh();
    }

    /** Changes whenever the password or two-step setup changes. */
    private static function credentialStamp(array $u): string
    {
        return hash('sha256', $u['password_hash'] . '|' . ($u['mfa_confirmed_at'] ?? ''));
    }

    /** The user who passed step 1 within the last 10 minutes. */
    public static function pendingUser(): ?array
    {
        $id = $_SESSION['pending_user_id'] ?? null;
        if (!$id || time() - (int) ($_SESSION['pending_at'] ?? 0) > 600) {
            return null;
        }
        $u = Db::get()->one('SELECT * FROM users WHERE id = :id AND active = 1', ['id' => (int) $id]);
        // If the password or two-step sign-in was reset meanwhile, the password step no longer counts.
        return $u && hash_equals(self::credentialStamp($u), (string) ($_SESSION['pending_cred'] ?? '')) ? $u : null;
    }

    /** Step 2 passed: fully sign in. */
    public static function completeLogin(array $user): void
    {
        Session::regenerate();
        unset($_SESSION['pending_user_id'], $_SESSION['pending_at'], $_SESSION['pending_cred']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['mfa_ok'] = true;
        Db::get()->update('users', ['last_login_at' => Clock::utc()], 'id = :id', ['id' => $user['id']]);
        self::refresh();
    }

    public static function logout(): void
    {
        Session::destroy();
        self::refresh();
    }

    // --- Second factors -----------------------------------------------------------------

    /** Verify an authenticator code for a user with a confirmed TOTP secret. */
    public static function verifyTotp(array $user, string $code): bool
    {
        if (($user['mfa_method'] ?? '') !== 'totp' || empty($user['mfa_secret'])) {
            return false;
        }
        $secret = Crypto::decrypt((string) $user['mfa_secret']);
        if ($secret === null) {
            return false;
        }
        $last = $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null;
        $step = Totp::verify($secret, $code, $last);
        if ($step === null) {
            return false;
        }
        // One statement decides who used the code, so two simultaneous requests cannot both succeed.
        return Db::get()->update('users', ['totp_last_step' => $step],
            'id = :id AND (totp_last_step IS NULL OR totp_last_step < :step)', ['id' => $user['id'], 'step' => $step]) === 1;
    }

    /** Email a 6-digit sign-in code (valid 10 minutes). */
    public static function sendEmailCode(array $user, string $purpose = 'login'): bool
    {
        $db = Db::get();
        // At most one email every 45 seconds per person; the code already sent keeps working.
        $recent = $db->one('SELECT id FROM email_codes WHERE user_id = :u AND purpose = :p AND attempts = 0 AND expires_at > :t',
            ['u' => $user['id'], 'p' => $purpose, 't' => gmdate('Y-m-d H:i:s', time() + 555)]);
        if ($recent) {
            return true;
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $db->delete('email_codes', 'user_id = :u AND purpose = :p', ['u' => $user['id'], 'p' => $purpose]);
        $db->insert('email_codes', [
            'user_id' => $user['id'], 'code_hash' => Crypto::codeHash($code),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 600), 'attempts' => 0, 'purpose' => $purpose,
        ]);
        $body = "Your sign-in code is: $code\n\nIt expires in 10 minutes. If you did not try to sign in, "
            . "you can ignore this email, and consider changing your password.";
        return Mailer::send((string) $user['email'], 'Your sign-in code', $body);
    }

    public static function verifyEmailCode(array $user, string $code, string $purpose = 'login'): bool
    {
        $db = Db::get();
        $row = $db->one(
            'SELECT * FROM email_codes WHERE user_id = :u AND purpose = :p ORDER BY id DESC',
            ['u' => $user['id'], 'p' => $purpose]
        );
        if (!$row || $row['expires_at'] < Clock::utc() || (int) $row['attempts'] >= 5) {
            return false;
        }
        // Use up one of the five tries first (in one statement, so parallel guesses all count).
        if ($db->run('UPDATE email_codes SET attempts = attempts + 1 WHERE id = :id AND attempts < 5', ['id' => $row['id']])->rowCount() !== 1) {
            return false;
        }
        return hash_equals($row['code_hash'], Crypto::codeHash($code))
            && $db->delete('email_codes', 'id = :id', ['id' => $row['id']]) === 1;
    }

    /** Create 10 new recovery codes (old ones are removed). Returns them for one-time display. @return list<string> */
    public static function newRecoveryCodes(int $userId): array
    {
        $db = Db::get();
        $db->delete('recovery_codes', 'user_id = :u', ['u' => $userId]);
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $c = '';
            for ($j = 0; $j < 10; $j++) {
                $c .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $codes[] = substr($c, 0, 5) . '-' . substr($c, 5);
            $db->insert('recovery_codes', ['user_id' => $userId, 'code_hash' => Crypto::codeHash($c)]);
        }
        return $codes;
    }

    public static function useRecoveryCode(array $user, string $code): bool
    {
        $db = Db::get();
        $row = $db->one(
            'SELECT id FROM recovery_codes WHERE user_id = :u AND code_hash = :h AND used_at IS NULL',
            ['u' => $user['id'], 'h' => Crypto::codeHash($code)]
        );
        if (!$row) {
            return false;
        }
        return $db->update('recovery_codes', ['used_at' => Clock::utc()], 'id = :id AND used_at IS NULL', ['id' => $row['id']]) === 1;
    }

    public static function remainingRecoveryCodes(int $userId): int
    {
        return (int) Db::get()->value('SELECT COUNT(*) FROM recovery_codes WHERE user_id = :u AND used_at IS NULL', ['u' => $userId]);
    }

    /** Password rules: at least 12 characters, not all one kind, not a very common password. */
    public static function passwordProblem(string $password, string $email = ''): ?string
    {
        if (mb_strlen($password) < 12) {
            return 'Use at least 12 characters.';
        }
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            return 'Use at most 72 characters.'; // the password hash (bcrypt) ignores anything longer
        }
        $lower = mb_strtolower($password);
        foreach (['password', '123456', 'qwerty', 'letmein', 'welcome', 'sacrament', 'bishop'] as $bad) {
            if (str_contains($lower, $bad) && mb_strlen($password) < 16) {
                return 'That password is too easy to guess. Try a longer phrase.';
            }
        }
        if ($email !== '' && str_contains($lower, explode('@', mb_strtolower($email))[0])) {
            return 'Do not use your email name in your password.';
        }
        if (count(array_unique(mb_str_split($password))) < 6) {
            return 'Use a greater variety of characters.';
        }
        return null;
    }
}
