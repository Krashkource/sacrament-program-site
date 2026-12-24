<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Core\Audit;
use SPM\Core\Clock;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Session;
use SPM\Domain\Users;
use SPM\Mail\Mailer;

/**
 * The signed-in person's own account: name, password, recovery codes, switching MFA method.
 */
final class AccountController extends Controller
{
    private const WRONG = 'Your password was not correct (after 5 wrong tries, wait 15 minutes).';

    public static function show(Request $req): never
    {
        $u = self::requireUser($req);
        self::admin('admin/account', [
            'title' => 'My account', 'nav' => 'account',
            'remaining' => Auth::remainingRecoveryCodes((int) $u['id']),
            'mustChange' => (int) $u['must_change_password'] === 1,
        ]);
    }

    public static function password(Request $req): never
    {
        $u = self::requireUser($req);
        [$current, $new, $confirm] = array_map(static fn ($k) => is_string($req->post[$k] ?? null) ? $req->post[$k] : '', ['current', 'new', 'confirm']);
        if (!Auth::confirmPassword($u, $current, $req)) {
            self::back('account', 'error', self::WRONG);
        }
        if ($new !== $confirm) {
            self::back('account', 'error', 'The new passwords do not match.');
        }
        if ($new === $current) {
            self::back('account', 'error', 'Choose a password different from the current one.');
        }
        if (($problem = Auth::passwordProblem($new, (string) $u['email'])) !== null) {
            self::back('account', 'error', $problem);
        }
        Users::changeOwnPassword((int) $u['id'], $new);
        // Sign out every other session of this account, keep this one.
        $keep = hash('sha256', session_id());
        Db::get()->delete('sessions', 'user_id = :u AND id <> :k', ['u' => $u['id'], 'k' => $keep]);
        Session::regenerate();
        Audit::log('account.password', (string) $u['email'], null, $req);
        self::back('', 'ok', 'Password changed.');
    }

    public static function name(Request $req): never
    {
        $u = self::requireUser($req);
        $name = $req->str('name', 120);
        if ($name === '') {
            self::back('account', 'error', 'Enter your name.');
        }
        Db::get()->update('users', ['name' => $name, 'updated_at' => Clock::utc()], 'id = :id', ['id' => $u['id']]);
        self::back('account', 'ok', 'Name updated.');
    }

    /**
     * The Owner's own email address (nobody else can change it for them). If codes are sent by email,
     * two-step sign-in is set up again so the new address is proven to work.
     */
    public static function email(Request $req): never
    {
        $u = self::requireUser($req, 'ownership.transfer');
        $email = mb_strtolower($req->str('email', 190));
        if (!Auth::confirmPassword($u, $req->post['password'] ?? null, $req)) {
            self::back('account', 'error', self::WRONG);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::back('account', 'error', 'Enter a valid email address.');
        }
        if (Db::get()->one('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => $u['id']])) {
            self::back('account', 'error', 'Another account already uses that email.');
        }
        Db::get()->update('users', ['email' => $email, 'updated_at' => Clock::utc()], 'id = :id', ['id' => $u['id']]);
        Audit::log('account.email', $email, 'was ' . $u['email'], $req);
        Mailer::send((string) $u['email'], 'Your sign-in email was changed',
            "The email for your account was changed to $email.\n\nIf you did not do this, sign in with that address or contact whoever runs the server.");
        if ($u['mfa_method'] === 'email') {
            self::restartMfa($u);
        }
        self::back('account', 'ok', 'Email changed. Use it the next time you sign in.');
    }

    public static function newRecovery(Request $req): never
    {
        $u = self::requireUser($req);
        if (!Auth::confirmPassword($u, $req->post['password'] ?? null, $req)) {
            self::back('account', 'error', self::WRONG);
        }
        $_SESSION['show_recovery'] = Auth::newRecoveryCodes((int) $u['id']);
        Audit::log('account.recovery_codes', (string) $u['email'], null, $req);
        Response::redirect(admin_url('recovery-codes'));
    }

    /** Switch MFA method: clears MFA and continues straight into setup (it is still required). */
    public static function resetMfa(Request $req): never
    {
        $u = self::requireUser($req);
        if (!Auth::confirmPassword($u, $req->post['password'] ?? null, $req)) {
            self::back('account', 'error', self::WRONG);
        }
        Audit::log('account.mfa_reset', (string) $u['email'], null, $req);
        self::restartMfa($u);
    }

    /** Clear two-step sign-in and go straight to setting it up again. */
    private static function restartMfa(array $u): never
    {
        Db::get()->update('users', ['mfa_method' => null, 'mfa_secret' => null, 'mfa_confirmed_at' => null, 'totp_last_step' => null],
            'id = :id', ['id' => $u['id']]);
        Db::get()->delete('recovery_codes', 'user_id = :u', ['u' => $u['id']]);
        Session::endAllFor((int) $u['id']); // sign out this account everywhere else
        Auth::beginPending((int) $u['id']);
        Response::redirect(admin_url('mfa-setup'));
    }
}
