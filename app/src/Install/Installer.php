<?php
declare(strict_types=1);

namespace SPM\Install;

use SPM\Core\Clock;
use SPM\Core\Config;
use SPM\Core\Crypto;
use SPM\Core\Db;
use SPM\Core\Schema;
use SPM\Core\Settings;
use SPM\Domain\Archive;
use SPM\Domain\Backgrounds;
use SPM\Domain\Hymns;
use SPM\Domain\Leadership;
use SPM\Domain\Missionaries;
use SPM\Domain\Users;

/**
 * Checks and actions used by public/setup.php.
 */
final class Installer
{
    public const LOCK = '/config/installed.lock';
    public const KEY_FILE = '/storage/setup-key.txt';
    public const EXTENSIONS = ['pdo_mysql' => 'database (MariaDB/MySQL)', 'gd' => 'images and QR codes', 'mbstring' => 'text handling',
        'sodium' => 'encryption', 'dom' => 'PDF and text cleaning', 'json' => 'data', 'openssl' => 'secure email', 'exif' => 'photo orientation (optional)'];
    public const WRITABLE = ['config', 'storage', 'storage/uploads', 'storage/backgrounds', 'storage/archive', 'storage/cache', 'storage/logs'];

    public static function isLocked(): bool
    {
        return is_file(SPM_ROOT . self::LOCK);
    }

    /**
     * Developer override: only on PHP's built-in server, on localhost, with SPM_DEV=1.
     * Lets developers run the installer with an older PHP or SQLite. Never active on a real host.
     */
    public static function devMode(): bool
    {
        return PHP_SAPI === 'cli-server' && getenv('SPM_DEV') === '1'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    }

    /** The one-time setup key that proves the installer has access to the server's files. */
    public static function setupKey(): string
    {
        $file = SPM_ROOT . self::KEY_FILE;
        if (!is_file($file)) {
            @mkdir(dirname($file), 0750, true);
            file_put_contents($file, implode('-', str_split(strtoupper(bin2hex(random_bytes(8))), 4)) . "\n");
            @chmod($file, 0640);
        }
        return trim((string) file_get_contents($file));
    }

    /** @return list<array{status:string,label:string,message:string}> */
    public static function serverChecks(): array
    {
        $out = [];
        $php = Versions::checkPhp(PHP_VERSION, Clock::today());
        if ($php['status'] === 'fail' && self::devMode()) {
            $php = ['status' => 'warn', 'message' => $php['message'] . ' (allowed in developer mode only)'];
        }
        $out[] = ['status' => $php['status'], 'label' => 'PHP version', 'message' => $php['message']];
        foreach (self::EXTENSIONS as $ext => $why) {
            $ok = extension_loaded($ext);
            $optional = $ext === 'exif' || ($ext === 'pdo_mysql' && self::devMode());
            $out[] = ['status' => $ok ? 'ok' : ($optional ? 'warn' : 'fail'), 'label' => "PHP extension: $ext",
                'message' => $ok ? "Installed ($why)." : "Missing — needed for $why. Turn it on in your hosting panel."];
        }
        if (extension_loaded('gd') && !function_exists('imagettftext')) {
            $out[] = ['status' => 'fail', 'label' => 'GD FreeType', 'message' => 'GD needs FreeType support for QR printouts.'];
        }
        foreach (self::WRITABLE as $dir) {
            $path = SPM_ROOT . '/' . $dir;
            if (!is_dir($path)) {
                @mkdir($path, 0750, true);
            }
            $ok = is_dir($path) && is_writable($path);
            $out[] = ['status' => $ok ? 'ok' : 'fail', 'label' => "Folder $dir", 'message' => $ok ? 'Writable.' : 'Not writable by PHP. Fix its permissions (usually 750 or 755).'];
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
        $out[] = ['status' => $https ? 'ok' : (self::devMode() ? 'warn' : 'fail'), 'label' => 'HTTPS',
            'message' => $https ? 'This site is using HTTPS.' : 'Open the installer with https://. Turn on a free certificate (such as Let’s Encrypt) in your hosting panel first.'];
        if (!is_file(SPM_ROOT . '/lib/dompdf/autoload.inc.php')) {
            $out[] = ['status' => 'fail', 'label' => 'PDF library', 'message' => 'lib/dompdf is missing. Upload the complete release.'];
        }
        return $out;
    }

    /**
     * Ask the web server for files that must never be served. Each should answer 403 or 404.
     * @return list<array{status:string,label:string,message:string}>
     */
    public static function protectionChecks(string $baseUrl): array
    {
        $probe = [
            'config folder' => '/config/protection-test.txt',
            'application code' => '/app/bootstrap.php',
            'stored uploads' => '/storage/setup-key.txt',
            'libraries' => '/lib/dompdf/VERSION',
            'hidden files' => '/.htaccess',
            'documentation' => '/docs/install-guide.md',
        ];
        // A harmless file, so the config folder is tested with something that is really there.
        @file_put_contents(SPM_ROOT . '/config/protection-test.txt', "This file must not be readable from the web.\n");
        $out = [];
        $public = str_ends_with(rtrim($baseUrl, '/'), '/public') ? substr(rtrim($baseUrl, '/'), 0, -7) : rtrim($baseUrl, '/');
        foreach ($probe as $label => $path) {
            [$code, $location] = self::httpStatus($public . $path);
            $result = self::judgeProbe($code, $location);
            if ($result === 'unknown') {
                $why = $code === null ? 'the server cannot reach itself' : "it answered $code";
                $out[] = ['status' => 'warn', 'label' => "Protected: $label", 'message' => "Could not test ($why). Open " . $public . $path . ' in your browser: it must not show the file.'];
                continue;
            }
            $ok = $result === 'blocked';
            $out[] = ['status' => $ok ? 'ok' : 'fail', 'label' => "Protected: $label",
                'message' => $ok ? "Blocked ($code)." : "Answered $code — this file can be downloaded. Make sure the .htaccess files were uploaded and that your host allows them (AllowOverride), or point the domain at the public folder."];
        }
        @unlink(SPM_ROOT . '/config/protection-test.txt');
        return $out;
    }

    /**
     * What an answer for a private file means: 'blocked', 'exposed' or 'unknown'.
     * Before installation the app answers unknown addresses by redirecting to setup.php, so that is "blocked" too.
     */
    public static function judgeProbe(?int $code, string $location = ''): string
    {
        if (in_array($code, [403, 404], true)) {
            return 'blocked';
        }
        if ($code !== null && $code >= 300 && $code < 400 && str_ends_with((string) parse_url($location, PHP_URL_PATH), '/setup.php')) {
            return 'blocked';
        }
        return $code !== null && $code >= 200 && $code < 300 ? 'exposed' : 'unknown';
    }

    /** @return array{0:?int,1:string} status code and Location header of the first answer */
    private static function httpStatus(string $url): array
    {
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 4, 'ignore_errors' => true, 'follow_location' => 0],
            'ssl' => ['verify_peer' => !self::devMode(), 'verify_peer_name' => !self::devMode()]]);
        $h = @get_headers($url, false, $ctx);
        if (!$h || !preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $h[0], $m)) {
            return [null, ''];
        }
        $location = '';
        foreach ($h as $line) {
            if (is_string($line) && stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, 9));
                break;
            }
        }
        return [(int) $m[1], $location];
    }

    /** Try a database connection. @return array{ok:bool,message:string,status?:string} */
    public static function testDatabase(array $db): array
    {
        try {
            $conn = Db::connect($db);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Could not connect: check the host, database name, user and password. (' . self::short($e->getMessage()) . ')'];
        }
        if ($db['driver'] === 'sqlite') {
            return ['ok' => true, 'status' => 'warn', 'message' => 'SQLite (developer mode).'];
        }
        $v = Versions::checkDatabase($conn->serverVersion(), Clock::today());
        if ($v['status'] === 'fail') {
            return ['ok' => false, 'message' => $v['message']];
        }
        $found = self::existingTables($conn);
        if ($found) {
            if (!self::isLeftover($conn, $found)) {
                return ['ok' => false, 'message' => 'This database already contains tables with the same names as this software ('
                    . implode(', ', array_slice($found, 0, 6)) . '). Use an empty database.'];
            }
            if (empty($db['cleanup'])) {
                return ['ok' => false, 'leftover' => true, 'message' => 'This database has tables left from an earlier installation attempt that did not finish ('
                    . implode(', ', array_slice($found, 0, 6)) . '). Tick “Remove the leftover tables” and try again.'];
            }
            Schema::dropAll($conn);
        }
        return ['ok' => true, 'status' => $v['status'], 'message' => $v['message']];
    }

    /** Which of this software's table names already exist in the database. @return list<string> */
    private static function existingTables(Db $conn): array
    {
        $names = Schema::tableNames();
        $in = implode(',', array_map(static fn ($n) => "'" . $n . "'", $names)); // fixed internal names
        $rows = $conn->all("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ($in)");
        return array_map(static fn ($r) => (string) ($r['t'] ?? $r['TABLE_NAME'] ?? ''), $rows);
    }

    /**
     * Tables left by a failed run of this installer: no accounts, no settings and no programs.
     * Only then may the installer remove them.
     */
    private static function isLeftover(Db $conn, array $found): bool
    {
        foreach (['users', 'settings', 'programs'] as $t) {
            if (in_array($t, $found, true) && (int) $conn->value("SELECT COUNT(*) FROM $t") > 0) {
                return false;
            }
        }
        return true;
    }

    private static function short(string $msg): string
    {
        // Never echo back passwords; PDO messages don't include them, but trim anyway.
        return mb_substr(preg_replace('/\s+/', ' ', $msg), 0, 160);
    }

    /** A random hard-to-guess admin path, e.g. "manage-7k2q9x4m3p". */
    public static function randomAdminPath(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $s = '';
        for ($i = 0; $i < 11; $i++) {
            $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        // Always include at least one digit, in a random position.
        $pos = random_int(0, 11);
        return 'manage-' . substr($s, 0, $pos) . random_int(2, 9) . substr($s, $pos);
    }

    public static function validAdminPath(string $p): bool
    {
        $reserved = ['program', 'missionaries', 'leadership', 'about', 'photo', 'bg', 'archive', 'assets', 'admin', 'setup', 'login', 'robots.txt'];
        return (bool) preg_match('/^[a-z0-9][a-z0-9-]{11,63}$/', $p) && !in_array($p, $reserved, true) && preg_match('/\d/', $p);
    }

    /**
     * Do the installation. $s holds everything the wizard collected.
     * Order matters: the config file and the lock are written last.
     */
    public static function install(array $s, string $ip): array
    {
        $appKey = Crypto::newKey();
        $config = [
            'db' => $s['db'],
            'app_key' => $appKey,
            'admin_path' => $s['admin_path'],
            'base_path' => null,
            'mail_log_only' => false,
        ];
        Config::load($config);
        $db = Db::connect($s['db']);
        Db::set($db);
        try {
            return self::installInto($db, $s, $config, $ip);
        } catch (\Throwable $e) {
            // The database step confirmed none of these tables existed, so removing them is safe
            // and lets the installation simply be tried again.
            try {
                Schema::dropAll($db);
            } catch (\Throwable) {
                // ignore; the original error matters more
            }
            throw $e;
        }
    }

    private static function installInto(Db $db, array $s, array $config, string $ip): array
    {
        Schema::install($db);
        Settings::reset();
        $site = $s['site'];
        foreach (['site_title', 'site_url', 'ward_name', 'address', 'meeting_time', 'timezone', 'unit_type', 'parent_type'] as $k) {
            if (isset($site[$k]) && $site[$k] !== '') {
                Settings::set($k, (string) $site[$k]);
            }
        }
        Settings::set('copyright_name', $s['owner']['name']);
        Settings::set('schema_version', (string) Schema::VERSION);
        Hymns::seed();
        Leadership::seedCallings();
        Backgrounds::seed();
        $ownerId = Users::createOwner($s['owner']['name'], $s['owner']['email'], $s['owner']['password']);
        $report = [];
        if (!empty($s['import']['csv'])) {
            $report[] = 'Missionaries imported: ' . Missionaries::importCsv((string) $s['import']['csv']);
        }
        if (!empty($s['import']['folder']) && is_dir($s['import']['folder'])) {
            $report[] = 'Old PDF programs added to the archive: ' . Archive::importFolder($s['import']['folder']);
        }
        $db->insert('install_record', [
            'accepted_at' => $s['agreement']['at'], 'software_version' => SPM_VERSION, 'owner_user_id' => $ownerId,
            'owner_name' => $s['agreement']['name'], 'agreement_hash' => $s['agreement']['hash'], 'ip' => $ip,
        ]);
        $file = Config::path();
        if (file_put_contents($file, Config::render($config), LOCK_EX) === false) {
            throw new \RuntimeException('Could not write config/config.php.');
        }
        @chmod($file, 0640);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true); // after a reinstall, never keep using the previous settings from memory
        }
        file_put_contents(SPM_ROOT . self::LOCK, 'Installed ' . gmdate('c') . ' version ' . SPM_VERSION . "\n");
        @unlink(SPM_ROOT . self::KEY_FILE);
        return $report;
    }
}
