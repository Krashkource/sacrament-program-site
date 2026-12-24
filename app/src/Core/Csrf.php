<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Cross-site request forgery protection: one random token per session,
 * checked on every POST in the admin area and installer.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function check(Request $req): void
    {
        if (!$req->post && (int) ($req->server['CONTENT_LENGTH'] ?? 0) > 0) {
            // PHP drops the whole form when it is bigger than post_max_size.
            http_response_code(413);
            Response::securityHeaders();
            echo View::render('admin/message', [
                'title' => 'That file is too large',
                'message' => 'This server accepts uploads up to ' . \SPM\Domain\Images::maxUploadLabel() . '. Nothing was saved. Go back and choose a smaller file.',
            ], 'admin/layout');
            exit;
        }
        $sent = $req->post['_csrf'] ?? ($req->server['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            http_response_code(400);
            Response::securityHeaders();
            echo View::render('admin/message', [
                'title' => 'Please try again',
                'message' => 'This form expired or was sent from another page. Go back, reload the page and try again.',
            ], 'admin/layout');
            exit;
        }
    }
}
