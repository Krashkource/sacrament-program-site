<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Core\Audit;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Settings;
use SPM\Export\QrCode;
use SPM\Export\QrLayouts;

/**
 * QR code export (Bishopric or higher). The code always points to the public home page.
 */
final class QrController extends Controller
{
    public static function index(Request $req): never
    {
        self::requireUser($req, 'qr.export');
        $url = self::siteUrl($req);
        self::admin('admin/qr', ['title' => 'QR code', 'nav' => 'qr', 'url' => $url,
            'preview' => QrCode::encode($url, 'Q')->svg(6), 'kinds' => QrLayouts::KINDS]);
    }

    public static function download(Request $req, array $p): never
    {
        self::requireUser($req, 'qr.export');
        $kind = $p['kind'];
        if (!isset(QrLayouts::KINDS[$kind])) {
            Response::notFound();
        }
        $format = (string) $req->get('format', 'pdf');
        $url = self::siteUrl($req);
        $base = 'Sacrament-Programs-QR-' . $kind;
        Audit::log('qr.export', $kind, $format, $req);
        if ($kind === 'code' && $format === 'svg') {
            self::send(QrCode::encode($url, 'Q')->svg(10), 'image/svg+xml', $base . '.svg');
        }
        if ($format === 'png') {
            self::send(QrLayouts::png($kind, $url), 'image/png', $base . '.png');
        }
        if ($kind === 'code') {
            Response::notFound();
        }
        self::send(QrLayouts::pdf($kind, $url), 'application/pdf', $base . '.pdf');
    }

    /** The public home page address: the stored setting, else this request's own host. */
    public static function siteUrl(Request $req): string
    {
        $stored = Settings::get('site_url');
        if ($stored !== '' && preg_match('#^https?://#', $stored)) {
            return rtrim($stored, '/') . '/';
        }
        $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($req->server['HTTP_HOST'] ?? 'localhost'));
        return ($req->isHttps() ? 'https' : 'http') . '://' . $host . \SPM\Core\Request::basePath() . '/';
    }

    private static function send(string $data, string $type, string $name): never
    {
        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($data));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $data;
        exit;
    }
}
