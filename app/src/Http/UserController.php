<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Auth\Roles;
use SPM\Core\Audit;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Session;
use SPM\Domain\Users;
use SPM\Mail\Mailer;
use SPM\Core\Settings;

/**
 * Account management for Administrators and the Owner.
 * Nobody manages an account at or above their own level; there is exactly one Owner.
 */
final class UserController extends Controller
{
    public static function index(Request $req): never
    {
        $u = self::requireUser($req, 'users.manage');
        self::admin('admin/users', ['title' => 'Accounts', 'nav' => 'users', 'users' => Users::all(),
            'assignable' => Roles::assignable((int) $u['level']), 'temp' => $_SESSION['temp_shown'] ?? null]);
    }

    public static function create(Request $req): never
    {
        $u = self::requireUser($req, 'users.manage');
        $temp = Users::tempPassword();
        try {
            $id = Users::create($req->str('name', 120), $req->str('email', 190), $req->int('level'), $temp, (int) $u['level']);
        } catch (\DomainException $e) {
            self::back('users', 'error', $e->getMessage());
        }
        $new = Users::find($id);
        Audit::log('user.create', (string) $new['email'], Roles::name((int) $new['level']), $req);
        self::deliverTemp($new, $temp, true);
        self::back('users/' . $id);
    }

    public static function edit(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'users.manage');
        $target = Users::find((int) $p['id']) ?? Response::notFound();
        $temp = $_SESSION['temp_shown'] ?? null;
        unset($_SESSION['temp_shown']);
        self::admin('admin/user-edit', [
            'title' => $target['name'], 'nav' => 'users', 'target' => $target,
            'canManage' => Roles::canManage((int) $u['level'], (int) $target['level']),
            'assignable' => Roles::assignable((int) $u['level']),
            'canTransfer' => Auth::can('ownership.transfer') && (int) $target['id'] !== (int) $u['id'],
            'temp' => $temp && (int) $temp['id'] === (int) $target['id'] ? $temp['password'] : null,
            'remaining' => Auth::remainingRecoveryCodes((int) $target['id']),
        ]);
    }

    public static function save(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'users.manage');
        $id = (int) $p['id'];
        try {
            Users::update($id, $req->str('name', 120), $req->str('email', 190), $req->int('level'), $req->str('active', 2) === '1', $u);
        } catch (\DomainException $e) {
            self::back('users/' . $id, 'error', $e->getMessage());
        }
        Audit::log('user.update', (string) (Users::find($id)['email'] ?? $id), null, $req);
        self::back('users/' . $id, 'ok', 'Account saved.');
    }

    public static function resetPassword(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'users.manage');
        $target = Users::find((int) $p['id']) ?? Response::notFound();
        $temp = Users::tempPassword();
        try {
            Users::resetPassword((int) $target['id'], $temp, $u);
        } catch (\DomainException $e) {
            self::back('users/' . $target['id'], 'error', $e->getMessage());
        }
        Audit::log('user.reset_password', (string) $target['email'], null, $req);
        self::deliverTemp($target, $temp, false);
        self::back('users/' . $target['id']);
    }

    public static function resetMfa(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'users.manage');
        $target = Users::find((int) $p['id']) ?? Response::notFound();
        try {
            Users::resetMfa((int) $target['id'], $u);
        } catch (\DomainException $e) {
            self::back('users/' . $target['id'], 'error', $e->getMessage());
        }
        Audit::log('user.reset_mfa', (string) $target['email'], null, $req);
        self::back('users/' . $target['id'], 'ok', 'Two-step sign-in was reset. They will set it up again at their next sign-in.');
    }

    public static function transfer(Request $req, array $p): never
    {
        $u = self::requireUser($req, 'ownership.transfer');
        $target = Users::find((int) $p['id']) ?? Response::notFound();
        if (!Auth::confirmPassword($u, $req->post['password'] ?? null, $req)) {
            self::back('users/' . $target['id'], 'error', 'Your password was not correct.');
        }
        try {
            Users::transferOwnership((int) $u['id'], (int) $target['id']);
        } catch (\DomainException $e) {
            self::back('users/' . $target['id'], 'error', $e->getMessage());
        }
        Settings::set('copyright_name', (string) $target['name']);
        Audit::log('ownership.transfer', (string) $target['email'], null, $req);
        Auth::refresh();
        self::back('', 'ok', $target['name'] . ' is now the Owner. You are now an Administrator.');
    }

    /** Email the temporary password if email works; always show it once on screen too. */
    private static function deliverTemp(array $target, string $temp, bool $isNew): void
    {
        $site = Settings::get('site_title');
        $body = ($isNew ? "An account was created for you on $site.\n\n" : "Your password on $site was reset.\n\n")
            . "Sign-in address: ask the person who set up your account (it is not published).\n"
            . "Temporary password (works for 7 days): $temp\n\nYou will choose a new password and set up two-step sign-in when you sign in.";
        $sent = Mailer::send((string) $target['email'], $isNew ? 'Your new account' : 'Your password was reset', $body);
        $_SESSION['temp_shown'] = ['id' => (int) $target['id'], 'password' => $temp];
        Session::flash($sent ? 'ok' : 'info', $sent
            ? 'Done. The temporary password was emailed and is also shown below (once).'
            : 'Done. Email could not be sent, so share the temporary password below in person or by phone.');
    }
}
