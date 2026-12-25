<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Core\Audit;
use SPM\Core\Clock;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Settings;
use SPM\Domain\Programs;
use SPM\Install\Versions;

/**
 * Admin home: the sign-in form when signed out, otherwise the dashboard.
 */
final class AdminController extends Controller
{
    public static function dashboard(Request $req): never
    {
        self::session($req);
        if (Auth::user() === null) {
            if (Auth::pendingUser() !== null) {
                Response::redirect(admin_url('verify'));
            }
            AuthController::loginForm($req);
        }
        $u = self::requireUser($req);
        $today = Clock::today();
        $warnings = [];
        if (Auth::can('settings.technical')) {
            $php = Versions::checkPhp(PHP_VERSION, $today);
            if ($php['status'] !== 'ok') {
                $warnings[] = $php['message'];
            }
            $left = Versions::phpDaysLeft(PHP_VERSION, $today);
            if ($left !== null && $left < 120) {
                $warnings[] = "Security support for PHP " . PHP_VERSION . " ends in $left days. Plan an upgrade with your host.";
            }
            if (is_file(SPM_ROOT . '/public/setup.php') && !is_file(SPM_ROOT . '/config/installed.lock')) {
                $warnings[] = 'The installer is not locked. Delete public/setup.php.';
            }
        }
        if (Auth::can('email.manage') && !Settings::bool('mail_tested')) {
            $warnings[] = 'Email has not been tested yet. Send a test email from Settings → Email.';
        }
        self::admin('admin/dashboard', [
            'title' => 'Dashboard',
            'current' => Programs::current(),
            'upcoming' => Programs::upcoming($today, 6),
            'warnings' => $warnings,
            'nextSunday' => Programs::nextSunday($today),
            'nav' => 'dashboard',
        ]);
    }

    public static function audit(Request $req): never
    {
        self::requireUser($req, 'audit.view');
        $page = max(1, $req->int('page', 1));
        $rows = Audit::recent(101, ($page - 1) * 100);
        self::admin('admin/audit', ['title' => 'Activity log', 'rows' => array_slice($rows, 0, 100), 'page' => $page,
            'more' => count($rows) > 100, 'nav' => 'audit']);
    }
}
