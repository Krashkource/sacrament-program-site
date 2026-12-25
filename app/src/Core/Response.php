<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Response helpers and the security headers sent with every page.
 */
final class Response
{
    /** The Content Security Policy. Keep public/.htaccess in step (it re-asserts the same policy). */
    public const CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; "
        . "font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    /** Send hardening headers. Called before any output. */
    public static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('Content-Security-Policy: ' . self::CSP);
        if (str_starts_with(Settings::get('site_url'), 'https://') && Request::overHttps($_SERVER)) {
            header('Strict-Transport-Security: max-age=31536000');
        }
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cache-Control: no-store');
    }

    public static function redirect(string $to, int $code = 303): never
    {
        header('Location: ' . $to, true, $code);
        exit;
    }

    public static function json(mixed $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Send a file from disk with the given type; used for photos and archive PDFs. */
    public static function file(string $path, string $type, ?string $downloadName = null, int $maxAge = 3600): never
    {
        if (!is_file($path)) {
            self::notFound();
        }
        header('Content-Type: ' . $type);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=' . $maxAge);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'");
        if ($downloadName !== null) {
            header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '', $downloadName) . '"');
        }
        readfile($path);
        exit;
    }

    /** Send generated data (a PDF or QR code) as a download, never cached or indexed. */
    public static function download(string $data, string $type, string $name): never
    {
        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($data));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        echo $data;
        exit;
    }

    public static function notFound(): never
    {
        http_response_code(404);
        self::securityHeaders();
        header('Content-Type: text/html; charset=UTF-8');
        echo View::render('public/404', ['title' => 'Page not found'], 'public/layout');
        exit;
    }

    public static function forbidden(string $message = 'You do not have permission to do that.'): never
    {
        http_response_code(403);
        self::securityHeaders();
        echo View::render('admin/message', ['title' => 'Not allowed', 'message' => $message], 'admin/layout');
        exit;
    }
}
