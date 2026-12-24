<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Auth\Totp;
use SPM\Core\Audit;
use SPM\Core\Clock;
use SPM\Core\Crypto;
use SPM\Core\Csrf;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Session;
use SPM\Core\Settings;
use SPM\Export\QrCode;

/**
 * Sign-in: password, then a required second factor. Accounts without MFA set it up right away.
 * Error messages are deliberately generic so they never reveal whether an account exists.
 */
final class AuthController extends Controller
{
    private const GENERIC = 'That sign-in did not work. Check your details and try again.';

    public static function loginForm(Request $req): never
    {
        self::admin('admin/login', ['title' => 'Sign in', 'bare' => true]);
    }

    public static function login(Request $req): never
    {
        self::session($req);
        Csrf::check($req);
        $email = $req->str('email', 190);
        $result = Auth::attemptPassword($email, is_string($req->post['password'] ?? null) ? $req->post['password'] : '', $req);
        if ($result === 'throttled') {
            Session::flash('error', 'Too many sign-in attempts. Please wait 15 minutes and try again.');
            Response::redirect(admin_url());
        }
        if ($result !== 'ok') {
            Session::flash('error', self::GENERIC);
            Response::redirect(admin_url());
        }
        $u = Auth::pendingUser();
        if (empty($u['mfa_confirmed_at'])) {
            Response::redirect(admin_url('mfa-setup'));
        }
        if ($u['mfa_method'] === 'email') {
            Auth::sendEmailCode($u);
        }
        Response::redirect(admin_url('verify'));
    }

    public static function verifyForm(Request $req): never
    {
        self::session($req);
        $u = Auth::pendingUser() ?? self::expired();
        if (empty($u['mfa_confirmed_at'])) {
            Response::redirect(admin_url('mfa-setup'));
        }
        self::admin('admin/verify', ['title' => 'Confirm it\'s you', 'bare' => true, 'method' => $u['mfa_method'],
            'mode' => $req->get('mode') === 'recovery' ? 'recovery' : 'code']);
    }

    public static function verify(Request $req): never
    {
        self::session($req);
        Csrf::check($req);
        $u = Auth::pendingUser() ?? self::expired();
        $attempt = Auth::beginAttempt((string) $u['email'], $req->ip()) ?? self::tooMany();
        $code = preg_replace('/[\s-]/', '', $req->str('code', 40));
        $mode = $req->str('mode', 10);
        $ok = false;
        if ($mode === 'recovery') {
            $ok = Auth::useRecoveryCode($u, strtoupper((string) $code));
            if ($ok) {
                Audit::log('login.recovery_code', (string) $u['email'], 'Remaining: ' . Auth::remainingRecoveryCodes((int) $u['id']), $req);
            }
        } elseif ($u['mfa_method'] === 'totp') {
            $ok = Auth::verifyTotp($u, (string) $code);
        } elseif ($u['mfa_method'] === 'email') {
            $ok = Auth::verifyEmailCode($u, (string) $code);
        }
        if (!$ok) {
            Session::flash('error', 'That code did not work. Try again.');
            Response::redirect(admin_url('verify' . ($mode === 'recovery' ? '?mode=recovery' : '')));
        }
        Auth::attemptSucceeded($attempt);
        Auth::completeLogin($u);
        Audit::log('login', (string) $u['email'], null, $req);
        if ($mode === 'recovery' && Auth::remainingRecoveryCodes((int) $u['id']) <= 3) {
            Session::flash('info', 'You are running low on recovery codes. Make new ones on your account page.');
        }
        Response::redirect(admin_url());
    }

    /** Resend the emailed code (at most once a minute). */
    public static function sendCode(Request $req): never
    {
        self::session($req);
        Csrf::check($req);
        $u = Auth::pendingUser() ?? self::expired();
        $last = (int) ($_SESSION['code_sent_at'] ?? 0);
        if ($u['mfa_method'] === 'email' && time() - $last >= 60) {
            $_SESSION['code_sent_at'] = time();
            Auth::sendEmailCode($u);
        }
        Session::flash('info', 'If your account uses email codes, a new code is on its way.');
        Response::redirect(admin_url('verify'));
    }

    /** First-time (or reset) MFA setup, right after the password step. */
    public static function setupForm(Request $req): never
    {
        self::session($req);
        $u = Auth::pendingUser() ?? self::expired();
        if (!empty($u['mfa_confirmed_at'])) {
            Response::redirect(admin_url('verify'));
        }
        $method = $req->get('method') === 'email' ? 'email' : ($req->get('method') === 'totp' ? 'totp' : null);
        $vars = ['title' => 'Set up two-step sign-in', 'bare' => true, 'method' => $method, 'email' => $u['email']];
        if ($method === 'totp') {
            $_SESSION['totp_setup'] ??= Totp::newSecret();
            $secret = $_SESSION['totp_setup'];
            $uri = Totp::uri($secret, (string) $u['email'], Settings::get('site_title'));
            $vars['secret'] = Totp::pretty($secret);
            $vars['qr'] = QrCode::encode($uri, 'L')->svg(5);
        }
        if ($method === 'email' && empty($_SESSION['email_setup_sent'])) {
            $_SESSION['email_setup_sent'] = time();
            Auth::sendEmailCode($u, 'setup');
        }
        self::admin('admin/mfa-setup', $vars);
    }

    public static function setup(Request $req): never
    {
        self::session($req);
        Csrf::check($req);
        $u = Auth::pendingUser() ?? self::expired();
        if (!empty($u['mfa_confirmed_at'])) {
            Response::redirect(admin_url('verify'));
        }
        $method = $req->str('method', 10);
        $code = preg_replace('/\s/', '', $req->str('code', 20));
        if ($req->str('resend', 2) === '1' && $method === 'email') {
            if (time() - (int) ($_SESSION['email_setup_sent'] ?? 0) >= 60) {
                $_SESSION['email_setup_sent'] = time();
                Auth::sendEmailCode($u, 'setup');
            }
            Session::flash('info', 'A new code is on its way.');
            Response::redirect(admin_url('mfa-setup?method=email'));
        }
        $attempt = Auth::beginAttempt((string) $u['email'], $req->ip()) ?? self::tooMany();
        $data = null;
        if ($method === 'totp' && !empty($_SESSION['totp_setup'])) {
            $step = Totp::verify($_SESSION['totp_setup'], (string) $code);
            if ($step !== null) {
                $data = ['mfa_method' => 'totp', 'mfa_secret' => Crypto::encrypt($_SESSION['totp_setup']), 'totp_last_step' => $step];
            }
        } elseif ($method === 'email') {
            if (Auth::verifyEmailCode($u, (string) $code, 'setup')) {
                $data = ['mfa_method' => 'email', 'mfa_secret' => null, 'totp_last_step' => null];
            }
        }
        if ($data === null) {
            Session::flash('error', 'That code did not work. Try again.');
            Response::redirect(admin_url('mfa-setup?method=' . ($method === 'email' ? 'email' : 'totp')));
        }
        Auth::attemptSucceeded($attempt);
        $data['mfa_confirmed_at'] = Clock::utc();
        $data['updated_at'] = Clock::utc();
        Db::get()->update('users', $data, 'id = :id', ['id' => $u['id']]);
        unset($_SESSION['totp_setup'], $_SESSION['email_setup_sent']);
        $codes = Auth::newRecoveryCodes((int) $u['id']);
        Audit::log('mfa.setup', (string) $u['email'], $data['mfa_method'], $req);
        Auth::completeLogin($u);
        $_SESSION['show_recovery'] = $codes;
        Response::redirect(admin_url('recovery-codes'));
    }

    /** Recovery codes are shown exactly once, right after they are made. */
    public static function recoveryCodes(Request $req): never
    {
        self::requireUser($req);
        $codes = $_SESSION['show_recovery'] ?? null;
        unset($_SESSION['show_recovery']);
        if (!$codes) {
            Response::redirect(admin_url('account'));
        }
        self::admin('admin/recovery-codes', ['title' => 'Your recovery codes', 'codes' => $codes]);
    }

    public static function logout(Request $req): never
    {
        self::session($req);
        Csrf::check($req);
        $u = Auth::user();
        if ($u) {
            Audit::log('logout', (string) $u['email'], null, $req);
        }
        Auth::logout();
        Response::redirect(admin_url());
    }

    private static function tooMany(): never
    {
        $_SESSION = [];
        Session::regenerate();
        $_SESSION['_last'] = time();
        Session::flash('error', 'Too many attempts. Please wait 15 minutes and sign in again.');
        Response::redirect(admin_url());
    }

    private static function expired(): never
    {
        Session::flash('info', 'Please sign in again.');
        Response::redirect(admin_url());
    }
}
