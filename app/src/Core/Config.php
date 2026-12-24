<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Read-only access to config/config.php (written by the installer).
 *
 * The file lives outside the public web folder and holds the database credentials,
 * the secret application key and the hidden admin address.
 */
final class Config
{
    /** @var array<string,mixed> */
    private static array $values = [];
    private static bool $loaded = false;

    public static function path(): string
    {
        return SPM_ROOT . '/config/config.php';
    }

    /** True once the installer has written a configuration file. */
    public static function exists(): bool
    {
        return is_file(self::path());
    }

    /** Load the config file (or an explicit array, used by tests and the installer). */
    public static function load(?array $values = null): void
    {
        if ($values !== null) {
            self::$values = $values;
        } elseif (self::exists()) {
            $loaded = require self::path();
            self::$values = is_array($loaded) ? $loaded : [];
        }
        self::$loaded = true;
    }

    /**
     * Get a value using dot notation, e.g. "db.host".
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$loaded) {
            self::load();
        }
        $node = self::$values;
        foreach (explode('.', $key) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return $default;
            }
            $node = $node[$part];
        }
        return $node;
    }

    /** The 32-byte application key used for encryption and keyed hashes. */
    public static function appKey(): string
    {
        $key = (string) self::get('app_key', '');
        $raw = base64_decode($key, true);
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('Missing or invalid app_key in config.');
        }
        return $raw;
    }

    /** The hidden admin path segment, e.g. "manage-7k2q9x4m3p". */
    public static function adminPath(): string
    {
        return (string) self::get('admin_path', '');
    }

    /** Render a PHP config file for the given values (used by the installer). */
    public static function render(array $values): string
    {
        return "<?php\n// sacrament-program-site configuration. Written by the installer.\n"
            . "// Keep this file private: it holds the database password and the application key.\n"
            . 'return ' . var_export($values, true) . ";\n";
    }
}
