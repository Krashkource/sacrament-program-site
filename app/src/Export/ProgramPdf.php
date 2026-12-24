<?php
declare(strict_types=1);

namespace SPM\Export;

use Dompdf\Dompdf;
use Dompdf\Options;
use SPM\Core\View;
use SPM\Domain\Announcements;
use SPM\Domain\Backgrounds;
use SPM\Domain\Programs;

/**
 * Generates a program PDF on demand from the latest data,
 * using the bundled Dompdf 3.1.6 and the same sheet template as the web page.
 */
final class ProgramPdf
{
    public static function render(array $program): string
    {
        require_once SPM_ROOT . '/lib/dompdf/autoload.inc.php';
        $bg = Programs::backgroundFor($program);
        $html = View::render('pdf/program', [
            'program' => $program,
            'items' => Programs::items((int) $program['id']),
            'announcements' => Announcements::shownOn($program),
            'bgPath' => $bg ? Backgrounds::washedPrint($bg) : null,
        ]);
        return self::cached($html);
    }

    /**
     * Building a PDF takes real work, and anyone can request one. The finished file is therefore kept
     * under a fingerprint of its exact content: unchanged programs are answered at once (so the
     * download address can't be used to overload the server), and any edit gives a new fingerprint
     * and so a freshly built PDF.
     */
    private static function cached(string $html): string
    {
        $dir = SPM_ROOT . '/storage/cache';
        $file = $dir . '/program-' . hash('sha256', SPM_VERSION . "\n" . $html) . '.pdf';
        if (is_file($file)) {
            return (string) file_get_contents($file);
        }
        $lock = @fopen($dir . '/pdf.lock', 'c');
        if ($lock) {
            flock($lock, LOCK_EX); // build one PDF at a time
            clearstatcache();
            if (is_file($file)) {
                return (string) file_get_contents($file);
            }
        }
        $pdf = self::htmlToPdf($html);
        $tmp = $file . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $pdf) !== false) {
            @chmod($tmp, 0640);
            @rename($tmp, $file);
        }
        foreach (glob($dir . '/program-*.pdf*') ?: [] as $old) {
            if ($old !== $file && filemtime($old) < time() - 7 * 86400) {
                @unlink($old);
            }
        }
        return $pdf;
    }

    public static function htmlToPdf(string $html, string $paper = 'letter', string $orientation = 'portrait'): string
    {
        require_once SPM_ROOT . '/lib/dompdf/autoload.inc.php';
        $o = new Options();
        // Only these folders can be read while making a PDF (never config or the application code).
        $o->setChroot(array_values(array_filter(array_map('realpath', [SPM_ROOT . '/lib/dompdf', SPM_ROOT . '/storage/uploads', SPM_ROOT . '/storage/cache']))));
        $o->setIsRemoteEnabled(false);        // never fetch anything from the internet
        $o->setIsPhpEnabled(false);
        $o->setIsJavascriptEnabled(false);
        $o->setDefaultFont('DejaVu Sans');
        $o->setFontCache(SPM_ROOT . '/storage/cache');
        $o->setTempDir(SPM_ROOT . '/storage/cache');
        $d = new Dompdf($o);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper($paper, $orientation);
        $d->render();
        return (string) $d->output();
    }
}
