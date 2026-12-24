<?php
declare(strict_types=1);

namespace SPM\Http;

use SPM\Core\Clock;
use SPM\Core\Request;
use SPM\Core\Response;
use SPM\Core\Settings;
use SPM\Domain\Announcements;
use SPM\Domain\Archive;
use SPM\Domain\Backgrounds;
use SPM\Domain\Leadership;
use SPM\Domain\Missionaries;
use SPM\Domain\Programs;
use SPM\Export\ProgramPdf;

/**
 * The public site: program list with auto-open countdown, program pages and PDFs,
 * missionaries, leadership, about page, and serving of photos/backgrounds/archive files.
 */
final class PublicController extends Controller
{
    public static function home(Request $req): never
    {
        $current = Programs::current();
        $programs = Programs::listForPublic();
        // Show the countdown only on the plain home address (the list link uses ?list).
        $countdown = $current !== null && !isset($req->query['list']);
        self::page('public/home', [
            'title' => Settings::get('site_title'),
            'current' => $current,
            'programs' => $programs,
            'archive' => Archive::publicList(),
            'countdown' => $countdown,
            'nav' => 'programs',
        ]);
    }

    /** A program shown as a printed-looking page. Only public programs are reachable. */
    public static function program(Request $req, array $p): never
    {
        $program = self::publicProgram($p['date']);
        $current = Programs::current();
        $isPast = $program['meeting_date'] < Clock::today() && (!$current || $current['id'] !== $program['id']);
        self::page('public/program', [
            'title' => long_date($program['meeting_date']),
            'program' => $program,
            'items' => Programs::items((int) $program['id']),
            'announcements' => Announcements::shownOn($program),
            'bg' => Programs::backgroundFor($program),
            'nav' => 'programs',
        ], $isPast);
    }

    /** Download: a fresh PDF built from the latest saved data. */
    public static function programPdf(Request $req, array $p): never
    {
        $program = self::publicProgram($p['date']);
        self::sendPdf(ProgramPdf::render($program), Programs::pdfName($program), true);
    }

    public static function missionaries(Request $req): never
    {
        if (!Missionaries::isVisible()) {
            Response::redirect(url('/'));
        }
        self::page('public/missionaries', [
            'title' => Missionaries::title(),
            'missionaries' => Missionaries::serving(),
            'nav' => 'missionaries',
        ], true); // people's names: keep out of search engines
    }

    public static function leadership(Request $req): never
    {
        if (!Leadership::isVisible()) {
            Response::redirect(url('/'));
        }
        self::page('public/leadership', [
            'title' => Leadership::title(),
            'groups' => Leadership::grouped(),
            'nav' => 'leadership',
        ], true);
    }

    public static function about(Request $req): never
    {
        self::page('public/about', ['title' => 'About this site', 'nav' => 'about']);
    }

    /** Announcement photos (random names; only files that exist in storage/uploads). */
    public static function photo(Request $req, array $p): never
    {
        $name = $p['name'];
        if (!preg_match('/^[a-f0-9]{24}\.(jpg|png)$/', $name)) {
            Response::notFound();
        }
        $type = str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg';
        Response::file(Announcements::uploadsDir() . '/' . $name, $type, null, 86400);
    }

    /** Uploaded backgrounds (built-in ones are plain static files under /assets). */
    public static function background(Request $req, array $p): never
    {
        $name = $p['name'];
        if (!preg_match('/^([a-z0-9-]{1,100})\.jpg$/', $name, $m)) {
            Response::notFound();
        }
        $print = str_ends_with($m[1], '-print');
        $wanted = $print ? substr($m[1], 0, -6) : $m[1];
        foreach (Backgrounds::all() as $bg) {
            if ($bg['name'] === $wanted && $bg['source'] !== 'builtin') {
                Response::file(Backgrounds::path($bg, $print), 'image/jpeg', null, 86400 * 7);
            }
        }
        Response::notFound();
    }

    /** Old PDF programs imported into the read-only archive. */
    public static function archive(Request $req, array $p): never
    {
        $row = Archive::find($p['name']);
        $visible = $row && in_array($row['file'], array_column(Archive::publicList(), 'file'), true);
        if (!$visible) {
            Response::notFound();
        }
        header('X-Robots-Tag: noindex, nofollow');
        Response::file(Archive::dir() . '/' . $row['file'], 'application/pdf', $row['original_name'], 3600);
    }

    /**
     * robots.txt. Past programs are kept out of search results with "noindex" headers, which
     * crawlers can only see if they are allowed to fetch the page, so program pages are not blocked here.
     * The admin path is deliberately never mentioned.
     */
    public static function robots(Request $req): never
    {
        header('Content-Type: text/plain; charset=UTF-8');
        $base = \SPM\Core\Request::basePath();
        echo "User-agent: *\nDisallow: $base/photo/\n";
        exit;
    }

    private static function publicProgram(string $date): array
    {
        $program = Programs::findByDate($date);
        if (!$program || !Programs::isPublic($program)) {
            Response::notFound();
        }
        $past = $program['meeting_date'] < Clock::today();
        if ($past && !Settings::bool('show_past_programs')) {
            $current = Programs::current();
            if (!$current || $current['id'] !== $program['id']) {
                Response::notFound();
            }
        }
        return $program;
    }

    public static function sendPdf(string $pdf, string $filename, bool $noindex): never
    {
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if ($noindex) {
            header('X-Robots-Tag: noindex, nofollow');
        }
        echo $pdf;
        exit;
    }
}
