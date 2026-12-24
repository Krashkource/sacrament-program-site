<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Auth\Auth;
use SPM\Core\Audit;
use SPM\Core\Crypto;
use SPM\Core\Db;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Settings;
use SPM\Domain\Archive;
use SPM\Domain\Backgrounds;
use SPM\Domain\Hymns;
use SPM\Domain\Leadership;
use SPM\Mail\Mailer;

/**
 * Site settings (Administrator+), email (Administrator+), backgrounds (Administrator+),
 * and advanced settings (Owner): level names, hymn lists, callings list, PDF archive.
 */
final class SettingsController extends Controller
{
    private const SITE_TEXT = [
        'site_title' => 120, 'site_url' => 200, 'ward_name' => 120, 'church_name' => 160, 'meeting_time' => 160,
        'address' => 200, 'map_url' => 500, 'recitation_title' => 160, 'testimony_line' => 255,
    ];
    private const SWITCHES = ['show_missionaries', 'show_leadership', 'show_past_programs'];

    public static function site(Request $req): never
    {
        self::requireUser($req, 'settings.site');
        self::admin('admin/settings-site', ['title' => 'Site settings', 'nav' => 'settings', 'tab' => 'site']);
    }

    public static function saveSite(Request $req): never
    {
        self::requireUser($req, 'settings.site');
        foreach (self::SITE_TEXT as $key => $max) {
            $v = $req->str($key, $max);
            if (in_array($key, ['site_url', 'map_url'], true) && $v !== '' && !preg_match('#^https?://#i', $v)) {
                self::back('settings', 'error', 'Web addresses must start with https://');
            }
            if (in_array($key, ['site_title', 'ward_name', 'church_name', 'recitation_title'], true) && $v === '') {
                self::back('settings', 'error', 'Site title, ward name, Church name and recitation title cannot be empty.');
            }
            Settings::set($key, $v);
        }
        foreach (self::SWITCHES as $key) {
            Settings::set($key, $req->str($key, 2) === '1' ? '1' : '0');
        }
        $parent = $req->str('parent_type', 10) === 'district' ? 'district' : 'stake';
        $unit = $req->str('unit_type', 10) === 'branch' || $parent === 'district' ? 'branch' : 'ward'; // districts have only branches
        Settings::set('parent_type', $parent);
        Settings::set('unit_type', $unit);
        Settings::set('countdown_seconds', (string) max(3, min(30, $req->int('countdown_seconds', 10))));
        $tz = $req->str('timezone', 64);
        if (in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            Settings::set('timezone', $tz);
        }
        Audit::log('settings.site', null, null, $req);
        self::back('settings', 'ok', 'Settings saved.');
    }

    public static function email(Request $req): never
    {
        self::requireUser($req, 'email.manage');
        self::admin('admin/settings-email', ['title' => 'Email settings', 'nav' => 'settings', 'tab' => 'email',
            'hasPass' => Settings::get('smtp_pass_enc') !== '', 'logOnly' => (bool) \SPM\Core\Config::get('mail_log_only', false)]);
    }

    public static function saveEmail(Request $req): never
    {
        self::requireUser($req, 'email.manage');
        $from = $req->str('mail_from', 190);
        if ($from !== '' && !Mailer::validSender($from)) {
            self::back('settings/email', 'error', 'The "from" address is not a valid email address.');
        }
        Settings::set('mail_method', $req->str('mail_method', 8) === 'smtp' ? 'smtp' : 'php');
        Settings::set('mail_from', $from);
        Settings::set('mail_from_name', $req->str('mail_from_name', 120));
        $oldServer = [Settings::get('smtp_host'), Settings::get('smtp_port'), Settings::get('smtp_user')];
        Settings::set('smtp_host', preg_replace('/[^A-Za-z0-9.\-]/', '', $req->str('smtp_host', 190)));
        Settings::set('smtp_port', (string) max(1, min(65535, $req->int('smtp_port', 587))));
        Settings::set('smtp_secure', in_array($req->str('smtp_secure', 4), ['tls', 'ssl', 'none'], true) ? $req->str('smtp_secure', 4) : 'tls');
        Settings::set('smtp_user', $req->str('smtp_user', 190));
        $pass = is_string($req->post['smtp_pass'] ?? null) ? $req->post['smtp_pass'] : '';
        if ($req->str('clear_pass', 2) === '1') {
            Settings::set('smtp_pass_enc', '');
        } elseif ($pass !== '') {
            Settings::set('smtp_pass_enc', Crypto::encrypt($pass)); // stored encrypted, never shown again
        } elseif ($oldServer !== [Settings::get('smtp_host'), Settings::get('smtp_port'), Settings::get('smtp_user')]
            && Settings::get('smtp_pass_enc') !== '') {
            // Never send a saved password to a different server than the one it was entered for.
            Settings::set('smtp_pass_enc', '');
            Settings::set('mail_tested', '0');
            self::back('settings/email', 'info', 'Saved. The mail server changed, so enter its password again.');
        }
        Settings::set('mail_tested', '0');
        Audit::log('settings.email', null, Settings::get('mail_method'), $req);
        self::back('settings/email', 'ok', 'Email settings saved. Send a test email to check them.');
    }

    public static function testEmail(Request $req): never
    {
        $u = self::requireUser($req, 'email.manage');
        $ok = Mailer::send((string) $u['email'], 'Test email', "This is a test email from " . Settings::get('site_title') . ".\n\nIf you can read this, email is working.");
        if ($ok) {
            Settings::set('mail_tested', '1');
            self::back('settings/email', 'ok', 'Test email sent to ' . $u['email'] . '. Check your inbox (and spam folder).');
        }
        self::back('settings/email', 'error', 'The test email could not be sent: ' . (Mailer::lastError() ?: 'unknown error') . '.');
    }

    public static function backgrounds(Request $req): never
    {
        self::requireUser($req, 'backgrounds.manage');
        self::admin('admin/settings-backgrounds', ['title' => 'Backgrounds', 'nav' => 'settings', 'tab' => 'backgrounds',
            'backgrounds' => Backgrounds::all()]);
    }

    public static function saveBackgrounds(Request $req): never
    {
        self::requireUser($req, 'backgrounds.manage');
        $action = $req->str('action', 20);
        if ($action === 'upload') {
            $f = self::upload($req, 'image');
            if ($f === null) {
                self::back('settings/backgrounds', 'error', 'Choose a JPEG or PNG image.');
            }
            if ($req->str('rights', 2) !== '1') {
                self::back('settings/backgrounds', 'error', 'Confirm that you have the right to use this image.');
            }
            try {
                Backgrounds::upload($f, $req->str('label', 120));
            } catch (\DomainException $e) {
                self::back('settings/backgrounds', 'error', $e->getMessage());
            }
            Audit::log('backgrounds.upload', $req->str('label', 120), null, $req);
            self::back('settings/backgrounds', 'ok', 'Background added.');
        }
        if ($action === 'delete') {
            Backgrounds::delete($req->int('id'));
            self::back('settings/backgrounds', 'ok', 'Background deleted.');
        }
        if ($action === 'restore') {
            Backgrounds::seed();
            self::back('settings/backgrounds', 'ok', 'Built-in backgrounds restored.');
        }
        $on = array_map('intval', is_array($req->post['enabled'] ?? null) ? $req->post['enabled'] : []);
        if (!$on) {
            self::back('settings/backgrounds', 'error', 'Keep at least one background turned on.');
        }
        foreach (Backgrounds::all() as $bg) {
            Backgrounds::setEnabled((int) $bg['id'], in_array((int) $bg['id'], $on, true));
        }
        self::back('settings/backgrounds', 'ok', 'Backgrounds saved.');
    }

    public static function advanced(Request $req): never
    {
        self::requireUser($req, 'settings.technical');
        self::admin('admin/settings-advanced', ['title' => 'Advanced settings', 'nav' => 'settings', 'tab' => 'advanced',
            'counts' => ['1985' => count(Hymns::list('1985')), 'hfhc' => count(Hymns::list('hfhc'))],
            'callingCount' => count(Leadership::callings()), 'archive' => Archive::all()]);
    }

    public static function saveAdvanced(Request $req): never
    {
        self::requireUser($req, 'settings.technical');
        switch ($req->str('action', 20)) {
            case 'levels':
                foreach ([4, 3, 2, 1] as $lvl) {
                    $v = $req->str('level_name_' . $lvl, 40);
                    Settings::set('level_name_' . $lvl, $v !== '' ? $v : Settings::DEFAULTS['level_name_' . $lvl]);
                }
                self::back('settings/advanced', 'ok', 'Level names saved.');
            case 'hymns':
                $book = $req->str('book', 8);
                if (!isset(Hymns::BOOKS[$book])) {
                    Response::notFound();
                }
                if (Hymns::count((string) ($req->post['list'] ?? '')) === 0 && count(Hymns::list($book)) > 0) {
                    self::back('settings/advanced', 'error', 'No hymns were found in that text, so the current list was kept. Use one “number | title” per line.');
                }
                $n = Hymns::import($book, (string) ($req->post['list'] ?? ''));
                Audit::log('hymns.import', $book, "$n", $req);
                self::back('settings/advanced', 'ok', "Saved $n hymn titles for " . Hymns::BOOKS[$book] . '.');
            case 'callings':
                $n = Leadership::importCallings((string) ($req->post['list'] ?? ''));
                if ($n === 0) {
                    self::back('settings/advanced', 'error', 'No callings were found in that text, so the current list was kept. Use “ward | Group | Calling” per line.');
                }
                Audit::log('callings.import', null, "$n", $req);
                self::back('settings/advanced', 'ok', "Callings list saved ($n callings).");
            case 'archive':
                $files = $req->files['pdfs'] ?? null;
                $count = 0;
                if (is_array($files) && is_array($files['name'] ?? null)) {
                    foreach ($files['name'] as $i => $name) {
                        $tmp = (string) ($files['tmp_name'][$i] ?? '');
                        if (($files['error'][$i] ?? 1) === UPLOAD_ERR_OK && $files['size'][$i] <= 20 * 1024 * 1024 && is_uploaded_file($tmp)
                            && Archive::importFile($tmp, (string) $name)) {
                            $count++;
                        }
                    }
                }
                Audit::log('archive.import', null, "$count", $req);
                self::back('settings/advanced', $count ? 'ok' : 'error', $count ? "Added $count PDF" . ($count === 1 ? '' : 's') . ' to the archive.' : 'No PDF files were added.');
            case 'archive-delete':
                Archive::delete($req->int('id'));
                self::back('settings/advanced', 'ok', 'Removed from the archive.');
        }
        Response::notFound();
    }

    /** Download a list as text, to edit and re-import. */
    public static function export(Request $req, array $p): never
    {
        self::requireUser($req, 'settings.technical');
        [$text, $name] = match ($p['kind']) {
            'hymns-1985' => [Hymns::export('1985'), 'hymns-1985.txt'],
            'hymns-hfhc' => [Hymns::export('hfhc'), 'hymns-for-home-and-church.txt'],
            'callings' => [Leadership::exportCallings(), 'callings.txt'],
            default => Response::notFound(),
        };
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        echo $text;
        exit;
    }
}
