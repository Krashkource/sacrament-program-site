<?php
declare(strict_types=1);

namespace SPM\Export;

use SPM\Core\Settings;
use SPM\Domain\Backgrounds;

/**
 * Printable QR code layouts that point to the public home page.
 *
 *  - poster: one full letter page
 *  - half:   two half-page copies on one letter page (cut along the dashed line)
 *  - cards:  eight cards on one letter page (2 x 4)
 *  - code:   the code alone
 *
 * Each layout is available as a PDF (vector text, built with Dompdf) or a 300 dpi PNG (built with GD).
 * Every printout carries the short "not an official Church publication" note.
 */
final class QrLayouts
{
    public const KINDS = ['poster' => 'Full-page poster', 'half' => 'Half-page flyers (2 per page)', 'cards' => 'Cards (8 per page)', 'code' => 'Code only'];
    private const DPI = 300;

    private static function font(bool $serif = true, bool $bold = false): string
    {
        $dir = SPM_ROOT . '/lib/dompdf/vendor/dompdf/dompdf/lib/fonts/';
        return $dir . ($serif ? 'DejaVuSerif' : 'DejaVuSans') . ($bold ? '-Bold' : '') . '.ttf';
    }

    /** Text for the printouts. */
    private static function texts(string $url): array
    {
        return [
            'ward' => Settings::get('ward_name'),
            'title' => 'Sacrament Meeting Programs',
            'scan' => 'Scan with your phone’s camera',
            'url' => preg_replace('#^https?://#', '', rtrim($url, '/')),
            'note' => Settings::get('print_disclaimer'),
        ];
    }

    private static function background(): ?array
    {
        $all = Backgrounds::enabled();
        foreach ($all as $bg) {
            if (str_starts_with($bg['name'], 'temple-')) {
                return $bg;
            }
        }
        return $all[0] ?? null;
    }

    // --- PDF --------------------------------------------------------------------------------

    public static function pdf(string $kind, string $url): string
    {
        $t = array_map('e', self::texts($url));
        $qr = QrCode::encode($url, 'Q')->dataUri(12);
        $bg = self::background();
        $bgPath = $bg ? Backgrounds::washedPrint($bg, 0.68) : null;
        $bgTag = $bgPath ? '<img class="bg" src="' . e($bgPath) . '" alt="">' : '';
        $css = '@page{size:letter;margin:0}body{margin:0;font-family:"DejaVu Serif",serif;color:#1d2230}'
            . '.bg{position:fixed;top:0;left:0;width:8.5in;height:11in;z-index:-1}'
            . '.abs{position:absolute;left:0;width:8.5in;text-align:center}'
            . '.qr{background:#fff;border-radius:.18in}.note{font-family:"DejaVu Sans",sans-serif;color:#333}'
            . '.cut{position:absolute;border:0 dashed #9aa}';
        $body = '';
        switch ($kind) {
            case 'poster':
                $body = $bgTag
                    . '<div class="abs" style="top:1.05in;font-size:34pt">' . $t['ward'] . '</div>'
                    . '<div class="abs" style="top:1.75in;font-size:20pt">' . $t['title'] . '</div>'
                    . '<div class="abs" style="top:2.65in"><img class="qr" src="' . $qr . '" style="width:5in;height:5in;padding:.25in"></div>'
                    . '<div class="abs" style="top:8.35in;font-size:19pt">' . $t['scan'] . '</div>'
                    . '<div class="abs" style="top:8.95in;font-size:14pt;font-family:\'DejaVu Sans\'">' . $t['url'] . '</div>'
                    . '<div class="abs note" style="top:10.35in;font-size:8pt">' . $t['note'] . '</div>';
                break;
            case 'half':
                foreach ([0.0, 5.5] as $top) {
                    $body .= '<div class="abs" style="top:' . ($top + 0.45) . 'in;font-size:22pt">' . $t['ward'] . '</div>'
                        . '<div class="abs" style="top:' . ($top + 0.95) . 'in;font-size:14pt">' . $t['title'] . '</div>'
                        . '<div class="abs" style="top:' . ($top + 1.45) . 'in"><img class="qr" src="' . $qr . '" style="width:2.6in;height:2.6in;padding:.12in"></div>'
                        . '<div class="abs" style="top:' . ($top + 4.45) . 'in;font-size:13pt">' . $t['scan'] . ' · <span style="font-family:\'DejaVu Sans\';font-size:11pt">' . $t['url'] . '</span></div>'
                        . '<div class="abs note" style="top:' . ($top + 5.05) . 'in;font-size:7pt">' . $t['note'] . '</div>';
                }
                $body = $bgTag . $body . '<div class="cut" style="top:5.5in;left:.3in;width:7.9in;border-top-width:1px"></div>';
                break;
            case 'cards':
                $w = 4.25;
                $h = 2.75;
                for ($r = 0; $r < 4; $r++) {
                    for ($c = 0; $c < 2; $c++) {
                        $x = $c * $w;
                        $y = $r * $h;
                        $body .= '<div style="position:absolute;left:' . ($x + 0.25) . 'in;top:' . ($y + 0.42) . 'in"><img class="qr" src="' . $qr . '" style="width:1.75in;height:1.75in;padding:.06in"></div>'
                            . '<div style="position:absolute;left:' . ($x + 2.2) . 'in;top:' . ($y + 0.55) . 'in;width:1.85in">'
                            . '<div style="font-size:12.5pt;line-height:1.2">' . $t['ward'] . '</div>'
                            . '<div style="font-size:9.5pt;margin-top:.06in">' . $t['title'] . '</div>'
                            . '<div style="font-size:8.5pt;margin-top:.14in">' . $t['scan'] . '</div>'
                            . '<div style="font-size:7.5pt;margin-top:.05in;font-family:\'DejaVu Sans\'">' . $t['url'] . '</div></div>'
                            . '<div class="note" style="position:absolute;left:' . $x . 'in;width:' . $w . 'in;text-align:center;top:' . ($y + 2.4) . 'in;font-size:5.5pt">' . $t['note'] . '</div>';
                    }
                }
                $cuts = '<div class="cut" style="left:4.25in;top:0;height:11in;border-left-width:1px"></div>';
                foreach ([2.75, 5.5, 8.25] as $y) {
                    $cuts .= '<div class="cut" style="top:' . $y . 'in;left:0;width:8.5in;border-top-width:1px"></div>';
                }
                $body = $bgTag . $body . $cuts;
                break;
            default:
                throw new \InvalidArgumentException('Unknown layout');
        }
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>' . $css . '</style></head><body>' . $body . '</body></html>';
        return ProgramPdf::htmlToPdf($html);
    }

    // --- PNG (300 dpi) ---------------------------------------------------------------------

    public static function png(string $kind, string $url): string
    {
        if ($kind === 'code') {
            return QrCode::encode($url, 'Q')->png(24);
        }
        $W = (int) (8.5 * self::DPI);
        $H = 11 * self::DPI;
        $img = imagecreatetruecolor($W, $H);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $bg = self::background();
        $bgPath = $bg ? Backgrounds::washedPrint($bg, 0.68) : null;
        if ($bgPath && ($src = @imagecreatefromjpeg($bgPath))) {
            imagecopyresampled($img, $src, 0, 0, 0, 0, $W, $H, imagesx($src), imagesy($src));
        }
        $t = self::texts($url);
        $qr = QrCode::encode($url, 'Q');
        $ink = imagecolorallocate($img, 29, 34, 48);
        $grey = imagecolorallocate($img, 51, 51, 51);
        $in = static fn (float $inches): int => (int) round($inches * self::DPI);

        switch ($kind) {
            case 'poster':
                self::text($img, $t['ward'], 34, $W / 2, $in(1.05), $ink, true);
                self::text($img, $t['title'], 20, $W / 2, $in(1.75), $ink, true);
                self::qr($img, $qr, (int) ($W / 2), $in(2.65), $in(5.5), $in(0.25));
                self::text($img, $t['scan'], 19, $W / 2, $in(8.35), $ink, true);
                self::text($img, $t['url'], 14, $W / 2, $in(8.95), $ink, false);
                self::text($img, $t['note'], 8, $W / 2, $in(10.35), $grey, false);
                break;
            case 'half':
                foreach ([0.0, 5.5] as $top) {
                    self::text($img, $t['ward'], 22, $W / 2, $in($top + 0.45), $ink, true);
                    self::text($img, $t['title'], 14, $W / 2, $in($top + 0.95), $ink, true);
                    self::qr($img, $qr, (int) ($W / 2), $in($top + 1.45), $in(2.84), $in(0.12));
                    self::text($img, $t['scan'] . ' · ' . $t['url'], 13, $W / 2, $in($top + 4.45), $ink, true);
                    self::text($img, $t['note'], 7, $W / 2, $in($top + 5.05), $grey, false);
                }
                self::dashed($img, $in(0.3), $in(5.5), $in(8.2), $in(5.5));
                break;
            case 'cards':
                for ($r = 0; $r < 4; $r++) {
                    for ($c = 0; $c < 2; $c++) {
                        $x = $c * 4.25;
                        $y = $r * 2.75;
                        self::qr($img, $qr, $in($x + 0.25 + 0.935), $in($y + 0.42), $in(1.87), $in(0.06));
                        self::text($img, $t['ward'], 12.5, $in($x + 2.2), $in($y + 0.55), $ink, true, 'left', $in(1.9));
                        self::text($img, $t['title'], 9.5, $in($x + 2.2), $in($y + 1.15), $ink, true, 'left', $in(1.9));
                        self::text($img, $t['scan'], 8.5, $in($x + 2.2), $in($y + 1.55), $ink, true, 'left', $in(1.9));
                        self::text($img, $t['url'], 7.5, $in($x + 2.2), $in($y + 1.8), $ink, false, 'left', $in(1.9));
                        self::text($img, $t['note'], 5.5, $in($x + 2.125), $in($y + 2.4), $grey, false);
                    }
                }
                self::dashed($img, $in(4.25), 0, $in(4.25), $H);
                foreach ([2.75, 5.5, 8.25] as $y) {
                    self::dashed($img, 0, $in($y), $W, $in($y));
                }
                break;
            default:
                throw new \InvalidArgumentException('Unknown layout');
        }
        ob_start();
        imagepng($img, null, 6);
        return (string) ob_get_clean();
    }

    /** White rounded card with the code, centred horizontally on $cx, top at $top. */
    private static function qr(\GdImage $img, QrCode $qr, int $cx, int $top, int $outer, int $pad): void
    {
        $white = imagecolorallocate($img, 255, 255, 255);
        $x0 = $cx - intdiv($outer, 2);
        $r = (int) ($outer * 0.04);
        imagefilledrectangle($img, $x0 + $r, $top, $x0 + $outer - $r, $top + $outer, $white);
        imagefilledrectangle($img, $x0, $top + $r, $x0 + $outer, $top + $outer - $r, $white);
        foreach ([[$x0 + $r, $top + $r], [$x0 + $outer - $r, $top + $r], [$x0 + $r, $top + $outer - $r], [$x0 + $outer - $r, $top + $outer - $r]] as [$x, $y]) {
            imagefilledellipse($img, $x, $y, 2 * $r, 2 * $r, $white);
        }
        $inner = $outer - 2 * $pad;
        $m = $qr->matrix();
        $n = count($m) + 8; // quiet zone of 4 on each side
        $module = $inner / $n;
        $black = imagecolorallocate($img, 0, 0, 0);
        foreach ($m as $y => $row) {
            foreach ($row as $x => $on) {
                if ($on) {
                    $px = (int) round($x0 + $pad + ($x + 4) * $module);
                    $py = (int) round($top + $pad + ($y + 4) * $module);
                    $px2 = (int) round($x0 + $pad + ($x + 5) * $module) - 1;
                    $py2 = (int) round($top + $pad + ($y + 5) * $module) - 1;
                    imagefilledrectangle($img, $px, $py, $px2, $py2, $black);
                }
            }
        }
    }

    /**
     * Draw text whose cap top sits at $top. $pt is in typographic points at 300 dpi.
     * GD's TrueType sizes assume 96 dpi, hence the conversion.
     */
    private static function text(\GdImage $img, string $s, float $pt, float $x, int $top, int $color, bool $serif, string $align = 'center', int $maxWidth = 0): void
    {
        $size = $pt * self::DPI / 96;
        $font = self::font($serif);
        $box = imagettfbbox($size, 0, $font, $s);
        $w = $box[2] - $box[0];
        if ($maxWidth > 0 && $w > $maxWidth) {
            $size *= $maxWidth / $w;
            $box = imagettfbbox($size, 0, $font, $s);
            $w = $box[2] - $box[0];
        }
        $ascent = -imagettfbbox($size, 0, $font, 'H')[7];
        $left = $align === 'center' ? (int) round($x - $w / 2) : (int) $x;
        imagettftext($img, $size, 0, $left, $top + $ascent, $color, $font, $s);
    }

    private static function dashed(\GdImage $img, int $x1, int $y1, int $x2, int $y2): void
    {
        $c = imagecolorallocate($img, 150, 160, 165);
        $style = array_merge(array_fill(0, 24, $c), array_fill(0, 18, IMG_COLOR_TRANSPARENT));
        imagesetstyle($img, $style);
        imagesetthickness($img, 3);
        imageline($img, $x1, $y1, $x2, $y2, IMG_COLOR_STYLED);
    }
}
