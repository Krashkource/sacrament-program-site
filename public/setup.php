<?php
/**
 * Installer. Runs once, then locks itself (config/installed.lock); after that it answers 404.
 *
 * Steps: agreement -> setup key -> server checks -> database -> site -> Owner account -> imports -> install.
 * Nothing is written until the last step.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require SPM_APP . '/src/Core/helpers.php';

use SPM\Auth\Auth;
use SPM\Core\Config;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\View;
use SPM\Install\Agreement;
use SPM\Install\Installer;

if (Installer::isLocked() || Config::exists()) {
    Config::load(['admin_path' => '', 'base_path' => null]);
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Page not found</title></head><body><h1>Page not found</h1></body></html>';
    exit;
}

Config::load(['admin_path' => '', 'base_path' => null]);
ini_set('session.gc_probability', '0');
ini_set('session.use_strict_mode', '1');
session_name('spm_setup');
session_set_cookie_params(['path' => Request::basePath() . '/', 'httponly' => true, 'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
$S = &$_SESSION['setup'];
$S ??= [];
Response::securityHeaders();
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/html; charset=UTF-8');

$req = Request::fromGlobals();
$steps = ['agree' => 'Agreement', 'key' => 'Setup key', 'checks' => 'Server check', 'database' => 'Database',
    'site' => 'Your ward', 'owner' => 'Owner account', 'import' => 'Import', 'install' => 'Install'];
$order = array_keys($steps);
$step = (string) ($req->query['step'] ?? 'agree');
if (!isset($steps[$step])) {
    $step = 'agree';
}
// Server-enforced order: you can't skip ahead past a step you haven't finished.
$done = $S['done'] ?? [];
foreach ($order as $s) {
    if ($s === $step) {
        break;
    }
    if (empty($done[$s])) {
        $step = $s;
        break;
    }
}
$errors = [];
$go = static function (string $to): never {
    header('Location: setup.php?step=' . $to, true, 303);
    exit;
};
$finish = static function (string $name) use (&$S): void {
    $S['done'][$name] = true;
};

if ($req->isPost()) {
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($req->post['_csrf'] ?? ''))) {
        $errors[] = 'The form expired. Please try again.';
    } else {
        switch ($step) {
            case 'agree':
                $name = $req->str('name', 120);
                if ($req->str('agree', 2) !== '1' || $name === '') {
                    $errors[] = 'Tick the box and type your full name to accept the agreement.';
                    break;
                }
                $S['agreement'] = ['name' => $name, 'at' => gmdate('Y-m-d H:i:s'), 'hash' => Agreement::hash()];
                $finish('agree');
                $go('key');
            case 'key':
                $given = strtoupper(preg_replace('/\s/', '', $req->str('key', 40)));
                if (!hash_equals(Installer::setupKey(), $given)) {
                    $errors[] = 'That key does not match. Copy it exactly from storage/setup-key.txt.';
                    break;
                }
                $finish('key');
                $go('checks');
            case 'checks':
                $checks = array_merge(Installer::serverChecks(), Installer::protectionChecks(selfBase($req)));
                if (in_array('fail', array_column($checks, 'status'), true)) {
                    $errors[] = 'Fix the items marked “Must fix”, then check again.';
                    break;
                }
                $finish('checks');
                $go('database');
            case 'database':
                $dbc = Installer::devMode() && $req->str('driver', 10) === 'sqlite'
                    ? ['driver' => 'sqlite', 'path' => SPM_ROOT . '/storage/dev.sqlite']
                    : ['driver' => 'mysql', 'host' => $req->str('host', 190) ?: 'localhost', 'port' => $req->int('port', 3306) ?: 3306,
                        'name' => $req->str('name', 64), 'user' => $req->str('user', 80), 'pass' => (string) ($req->post['pass'] ?? '')];
                $S['db_form'] = array_diff_key($dbc, ['pass' => 1]);
                $r = Installer::testDatabase($dbc + ['cleanup' => $req->str('cleanup', 2) === '1']);
                $S['db_leftover'] = !empty($r['leftover']);
                if (!$r['ok']) {
                    $errors[] = $r['message'];
                    break;
                }
                $S['db'] = $dbc;
                $S['db_message'] = $r['message'];
                $finish('database');
                $go('site');
            case 'site':
                $site = [];
                foreach (['ward_name' => 120, 'site_title' => 120, 'site_url' => 200, 'address' => 200, 'meeting_time' => 160] as $k => $max) {
                    $site[$k] = $req->str($k, $max);
                }
                $site['parent_type'] = $req->str('parent_type', 10) === 'district' ? 'district' : 'stake';
                $site['unit_type'] = $req->str('unit_type', 10) === 'branch' || $site['parent_type'] === 'district' ? 'branch' : 'ward';
                $tz = $req->str('timezone', 64);
                $site['timezone'] = in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'America/Denver';
                $adminPath = strtolower($req->str('admin_path', 64));
                $S['site'] = $site;
                $S['admin_path'] = $adminPath;
                if ($site['ward_name'] === '' || $site['site_title'] === '') {
                    $errors[] = 'Enter the ward name and site title.';
                }
                if ($site['site_url'] !== '' && !preg_match('#^https://#', $site['site_url']) && !Installer::devMode()) {
                    $errors[] = 'The public address must start with https://';
                }
                if (!Installer::validAdminPath($adminPath)) {
                    $errors[] = 'The admin address must be 12–64 lowercase letters, numbers or dashes, and include a number.';
                }
                if (!$errors) {
                    $finish('site');
                    $go('owner');
                }
                break;
            case 'owner':
                $name = $req->str('name', 120);
                $email = mb_strtolower($req->str('email', 190));
                $pass = (string) ($req->post['password'] ?? '');
                $S['owner_form'] = ['name' => $name, 'email' => $email];
                if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Enter your name and a valid email address.';
                } elseif ($pass !== (string) ($req->post['confirm'] ?? '')) {
                    $errors[] = 'The passwords do not match.';
                } elseif (($p = Auth::passwordProblem($pass, $email)) !== null) {
                    $errors[] = $p;
                }
                if (!$errors) {
                    $S['owner'] = ['name' => $name, 'email' => $email, 'password' => $pass];
                    $finish('owner');
                    $go('import');
                }
                break;
            case 'import':
                $imp = ['csv' => null, 'folder' => null, 'delete_csv' => null];
                $f = $req->files['csv'] ?? null;
                if (is_array($f) && ($f['error'] ?? 4) === UPLOAD_ERR_OK && $f['size'] <= 512 * 1024 && is_uploaded_file((string) $f['tmp_name'])) {
                    $imp['csv'] = (string) file_get_contents((string) $f['tmp_name']);
                }
                $csvPath = $req->str('csv_path', 500);
                if ($imp['csv'] === null && $csvPath !== '') {
                    $real = realpath($csvPath);
                    if ($real === false || !is_file($real) || strtolower(pathinfo($real, PATHINFO_EXTENSION)) !== 'csv' || filesize($real) > 512 * 1024) {
                        $errors[] = 'The missionaries CSV path was not found (or is not a .csv file).';
                    } else {
                        $imp['csv'] = (string) file_get_contents($real);
                        $imp['delete_csv'] = $req->str('delete_csv', 2) === '1' ? $real : null;
                    }
                }
                $folder = $req->str('pdf_folder', 500);
                if ($folder !== '') {
                    $real = realpath($folder);
                    if ($real === false || !is_dir($real)) {
                        $errors[] = 'The PDF folder was not found.';
                    } else {
                        $imp['folder'] = $real;
                    }
                }
                if ($imp['csv'] !== null && !mb_check_encoding($imp['csv'], 'UTF-8')) {
                    $imp['csv'] = mb_convert_encoding($imp['csv'], 'UTF-8', 'Windows-1252');
                }
                if (!$errors) {
                    $S['import'] = $imp;
                    $finish('import');
                    $go('install');
                }
                break;
            case 'install':
                try {
                    $report = Installer::install($S, $req->ip());
                    if (!empty($S['import']['delete_csv']) && is_file($S['import']['delete_csv'])) {
                        $report[] = @unlink($S['import']['delete_csv'])
                            ? 'The old missionaries CSV file was deleted.'
                            : 'Could not delete the old missionaries CSV file. Delete it yourself; it can be downloaded by anyone.';
                    }
                } catch (Throwable $e) {
                    error_log('Install failed: ' . $e->getMessage());
                    $errors[] = 'Installation failed: ' . mb_substr($e->getMessage(), 0, 200) . ' Nothing was locked; fix the problem and try again with an empty database.';
                    break;
                }
                $adminUrl = rtrim(($S['site']['site_url'] ?: selfBase($req)), '/') . '/' . $S['admin_path'] . '/';
                $_SESSION = [];
                session_destroy();
                echo View::render('install/done', ['adminUrl' => $adminUrl, 'report' => $report], 'install/layout');
                exit;
        }
    }
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$vars = ['step' => $step, 'steps' => $steps, 'errors' => $errors, 'S' => $S, 'csrf' => $_SESSION['csrf'], 'dev' => Installer::devMode()];
if ($step === 'key') {
    Installer::setupKey(); // make sure the file exists so the person can open it
}
if ($step === 'checks') {
    $vars['checks'] = array_merge(Installer::serverChecks(), Installer::protectionChecks(selfBase($req)));
}
if ($step === 'site') {
    $S['admin_path'] ??= Installer::randomAdminPath();
    $vars['S'] = $S;
    $vars['suggestUrl'] = selfBase($req) . '/';
}
echo View::render('install/' . $step, $vars, 'install/layout');

/** Absolute URL of the site root as seen by this request (without trailing slash). */
function selfBase(Request $req): string
{
    $https = $req->isHttps();
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($req->server['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $host . Request::basePath();
}
