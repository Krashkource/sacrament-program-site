<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Database-backed sessions for the admin area.
 *
 * Storing sessions in the database avoids depending on the host's session settings
 * (such as a misconfigured session.gc_divisor) and lets the application expire them itself.
 * Public pages never start a session.
 */
final class Session
{
    public const IDLE_SECONDS = 1800;      // 30 minutes without activity
    public const ABSOLUTE_SECONDS = 43200; // 12 hours at most

    private static bool $started = false;

    public static function start(Request $req): void
    {
        if (self::$started) {
            return;
        }
        session_set_save_handler(new SessionStore(), true);
        session_name('spm_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Request::basePath() . '/',
            'secure' => $req->isHttps() || str_starts_with(Settings::get('site_url'), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_probability', '0'); // we clean up ourselves in gc()
        session_start();
        self::$started = true;

        $now = time();
        $created = (int) ($_SESSION['_created'] ?? $now);
        $last = (int) ($_SESSION['_last'] ?? $now);
        if ($now - $last > self::IDLE_SECONDS || $now - $created > self::ABSOLUTE_SECONDS) {
            self::destroy();
            session_start();
            $created = $now;
            $_SESSION['_flash'][] = ['info', 'Your session ended. Please sign in again.'];
        }
        $_SESSION['_created'] = $created;
        $_SESSION['_last'] = $now;

        if (random_int(1, 50) === 1) {
            (new SessionStore())->gc(self::ABSOLUTE_SECONDS);
        }
    }

    /** New session id after sign-in or privilege change (prevents fixation). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = [$type, $message];
    }

    /** @return list<array{0:string,1:string}> */
    public static function takeFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Remove every session of a user (after password or MFA reset). */
    public static function endAllFor(int $userId): void
    {
        Db::get()->delete('sessions', 'user_id = :u', ['u' => $userId]);
    }

}
