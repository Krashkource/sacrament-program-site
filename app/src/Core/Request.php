<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * The current HTTP request, read once from PHP's globals.
 */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $files,
        public readonly array $server,
        public readonly array $cookies,
    ) {
    }

    public static function fromGlobals(): Request
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) parse_url($uri, PHP_URL_PATH);
        // When the app runs below a sub-folder (or behind the root .htaccess fallback),
        // strip the base path so routes always start at "/".
        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . ltrim(rawurldecode($path), '/');
        if (str_ends_with($path, '/index.php')) {
            $path = substr($path, 0, -9);
        }
        return new Request(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            $_COOKIE
        );
    }

    /** URL path prefix of the application, without trailing slash ("" at the domain root). */
    public static function basePath(): string
    {
        $configured = Config::get('base_path');
        if (is_string($configured)) {
            return rtrim($configured, '/');
        }
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($script), '/');
        // The root .htaccess fallback routes into /public; hide that from URLs.
        if (str_ends_with($dir, '/public')) {
            $dir = substr($dir, 0, -7);
        }
        return $dir === '.' ? '' : $dir;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** A POSTed string, trimmed, with a length limit. */
    public function str(string $key, int $max = 1000): string
    {
        $v = $this->post[$key] ?? '';
        if (!is_string($v)) {
            return '';
        }
        $v = trim(str_replace("\0", '', $v));
        return mb_substr($v, 0, $max);
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function ip(): string
    {
        // Only REMOTE_ADDR is trusted; forwarded headers can be forged.
        return substr((string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 64);
    }

    public function isHttps(): bool
    {
        return self::overHttps($this->server);
    }

    public static function overHttps(array $server): bool
    {
        $https = $server['HTTPS'] ?? '';
        return ($https !== '' && strtolower((string) $https) !== 'off') || (string) ($server['SERVER_PORT'] ?? '') === '443';
    }

    /** This site's address as seen by this request, without a trailing slash. */
    public function siteAddress(): string
    {
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($this->server['HTTP_HOST'] ?? 'localhost'));
        return ($this->isHttps() ? 'https' : 'http') . '://' . $host . self::basePath();
    }
}
