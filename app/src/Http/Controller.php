<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Core\Csrf;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Session;
use SPM\Core\Settings;
use SPM\Core\View;

/**
 * Shared helpers for controllers: rendering, sign-in checks, permission checks.
 */
abstract class Controller
{
    /** Render a public page. */
    protected static function page(string $template, array $vars = [], bool $noindex = false, int $cacheSeconds = 0): never
    {
        Response::securityHeaders($cacheSeconds === 0);
        header('Content-Type: text/html; charset=UTF-8');
        if ($cacheSeconds > 0) {
            header('Cache-Control: public, max-age=' . $cacheSeconds);
        }
        if ($noindex) {
            header('X-Robots-Tag: noindex, nofollow');
        }
        echo View::render($template, $vars + ['noindex' => $noindex], 'public/layout');
        exit;
    }

    /** Start the admin session (admin pages only). */
    protected static function session(Request $req): void
    {
        // The admin area is only served over HTTPS (when the site's address is an https one).
        // A proxy that already handled HTTPS says so in X-Forwarded-Proto; then there is nothing to redirect.
        $site = Settings::get('site_url');
        if (str_starts_with($site, 'https://') && !$req->isHttps()
            && strtolower((string) ($req->server['HTTP_X_FORWARDED_PROTO'] ?? '')) !== 'https') {
            Response::redirect(rtrim($site, '/') . '/' . \SPM\Core\Config::adminPath() . '/');
        }
        Session::start($req);
        header('X-Robots-Tag: noindex, nofollow');
    }

    /** Render an admin page. */
    protected static function admin(string $template, array $vars = []): never
    {
        Response::securityHeaders();
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex, nofollow');
        echo View::render($template, $vars + ['user' => Auth::user(), 'flash' => Session::takeFlash()], 'admin/layout');
        exit;
    }

    /**
     * Require a fully signed-in user (password + MFA) and, optionally, a permission.
     * Also handles the forced password change. POST requests are CSRF-checked here.
     */
    protected static function requireUser(Request $req, ?string $permission = null): array
    {
        self::session($req);
        $u = Auth::user();
        if ($u === null) {
            Response::redirect(admin_url()); // the dashboard address shows the sign-in form
        }
        if ($req->isPost()) {
            Csrf::check($req);
        }
        $exempt = ['/account', '/account/password', '/logout', '/recovery-codes'];
        $isExempt = (bool) array_filter($exempt, static fn ($p) => str_ends_with(rtrim($req->path, '/'), $p));
        if ((int) $u['must_change_password'] === 1 && !$isExempt) {
            Session::flash('info', 'Please choose a new password to continue.');
            Response::redirect(admin_url('account'));
        }
        if ($permission !== null && !Auth::can($permission)) {
            Response::forbidden();
        }
        return $u;
    }

    protected static function back(string $path, string $type = 'ok', ?string $message = null): never
    {
        if ($message !== null) {
            Session::flash($type, $message);
        }
        Response::redirect(admin_url($path));
    }

    /** A posted date (YYYY-MM-DD) or null. */
    protected static function postDate(Request $req, string $key): ?string
    {
        $v = $req->str($key, 10);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && \SPM\Domain\Programs::validDate($v) ? $v : null;
    }

    /** The uploaded file array for a field, or null when nothing was chosen. */
    protected static function upload(Request $req, string $key): ?array
    {
        $f = $req->files[$key] ?? null;
        if (!is_array($f) || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $f;
    }
}
