<?php
declare(strict_types=1);

namespace SPM\Export;

/**
 * QR code generator (ISO/IEC 18004), written for this project so no outside library is needed.
 *
 * Supports byte mode, versions 1-10 (up to 271 bytes at level L / 213 at level M),
 * all four error-correction levels, automatic version and mask selection.
 * Used for the printable site QR code and the authenticator setup code.
 *
 * Output: a square boolean matrix (true = dark), SVG, or a GD image (PNG).
 */
final class QrCode
{
    /** @var list<list<bool>> */
    private array $m = [];
    /** @var list<list<bool>> true where a function pattern lives (not data) */
    private array $fn = [];
    private int $size;

    // [ecCodewordsPerBlock, g1Blocks, g1DataCw, g2Blocks, g2DataCw] per version, per level.
    private const EC = [
        'L' => [1 => [7, 1, 19, 0, 0], [10, 1, 34, 0, 0], [15, 1, 55, 0, 0], [20, 1, 80, 0, 0], [26, 1, 108, 0, 0],
                [18, 2, 68, 0, 0], [20, 2, 78, 0, 0], [24, 2, 97, 0, 0], [30, 2, 116, 0, 0], [18, 2, 68, 2, 69]],
        'M' => [1 => [10, 1, 16, 0, 0], [16, 1, 28, 0, 0], [26, 1, 44, 0, 0], [18, 2, 32, 0, 0], [24, 2, 43, 0, 0],
                [16, 4, 27, 0, 0], [18, 4, 31, 0, 0], [22, 2, 38, 2, 39], [22, 3, 36, 2, 37], [26, 4, 43, 1, 44]],
        'Q' => [1 => [13, 1, 13, 0, 0], [22, 1, 22, 0, 0], [18, 2, 17, 0, 0], [26, 2, 24, 0, 0], [18, 2, 15, 2, 16],
                [24, 4, 19, 0, 0], [18, 2, 14, 4, 15], [22, 4, 18, 2, 19], [20, 4, 16, 4, 17], [24, 6, 19, 2, 20]],
        'H' => [1 => [17, 1, 9, 0, 0], [28, 1, 16, 0, 0], [22, 2, 13, 0, 0], [16, 4, 9, 0, 0], [22, 2, 11, 2, 12],
                [28, 4, 15, 0, 0], [26, 4, 13, 1, 14], [26, 4, 14, 2, 15], [24, 4, 12, 4, 13], [28, 6, 15, 2, 16]],
    ];
    private const ALIGN = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];
    private const EC_BITS = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];
    private const REMAINDER = [1 => 0, 7, 7, 7, 7, 7, 0, 0, 0, 0];

    /** @var list<int> */
    private static array $exp = [];
    /** @var list<int> */
    private static array $log = [];

    private function __construct(public readonly int $version, public readonly string $level)
    {
        $this->size = $version * 4 + 17;
    }

    /** Encode text; picks the smallest version that fits. */
    public static function encode(string $text, string $level = 'M'): self
    {
        $level = strtoupper($level);
        if (!isset(self::EC[$level])) {
            throw new \InvalidArgumentException('Level must be L, M, Q or H');
        }
        $len = strlen($text);
        for ($v = 1; $v <= 10; $v++) {
            [, $b1, $d1, $b2, $d2] = self::EC[$level][$v];
            $capacityBits = ($b1 * $d1 + $b2 * $d2) * 8;
            $needed = 4 + ($v < 10 ? 8 : 16) + 8 * $len;
            if ($needed <= $capacityBits) {
                $qr = new self($v, $level);
                $qr->build($text);
                return $qr;
            }
        }
        throw new \LengthException('Text too long for a version 1-10 QR code.');
    }

    public function size(): int
    {
        return $this->size;
    }

    /** @return list<list<bool>> */
    public function matrix(): array
    {
        return $this->m;
    }

    /** SVG with a quiet zone of 4 modules; dark modules drawn as one path. */
    public function svg(int $pixelSize = 8, string $dark = '#000000', string $light = '#ffffff'): string
    {
        $q = 4;
        $n = $this->size + 2 * $q;
        $d = '';
        foreach ($this->m as $y => $row) {
            foreach ($row as $x => $on) {
                if ($on) {
                    $d .= 'M' . ($x + $q) . ' ' . ($y + $q) . 'h1v1h-1z';
                }
            }
        }
        $px = $n * $pixelSize;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $n . ' ' . $n . '" width="' . $px . '" height="' . $px
            . '" shape-rendering="crispEdges"><rect width="' . $n . '" height="' . $n . '" fill="' . $light . '"/>'
            . '<path d="' . $d . '" fill="' . $dark . '"/></svg>';
    }

    /** GD image with a quiet zone of 4 modules. */
    public function image(int $pixelSize = 10): \GdImage
    {
        $q = 4;
        $n = ($this->size + 2 * $q) * $pixelSize;
        $img = imagecreatetruecolor($n, $n);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $n - 1, $n - 1, $white);
        foreach ($this->m as $y => $row) {
            foreach ($row as $x => $on) {
                if ($on) {
                    $x0 = ($x + $q) * $pixelSize;
                    $y0 = ($y + $q) * $pixelSize;
                    imagefilledrectangle($img, $x0, $y0, $x0 + $pixelSize - 1, $y0 + $pixelSize - 1, $black);
                }
            }
        }
        return $img;
    }

    public function png(int $pixelSize = 10): string
    {
        $img = $this->image($pixelSize);
        ob_start();
        imagepng($img);
        return (string) ob_get_clean();
    }

    /** PNG as a data: URI (for the authenticator setup page and PDFs). */
    public function dataUri(int $pixelSize = 8): string
    {
        return 'data:image/png;base64,' . base64_encode($this->png($pixelSize));
    }

    // --- Building -----------------------------------------------------------------------

    private function build(string $text): void
    {
        $codewords = $this->codewords($text);
        $this->m = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->fn = $this->m;
        $this->drawFunctionPatterns();
        $this->placeData($codewords);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $base = $this->m;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->m = $base;
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $p = $this->penalty();
            if ($p < $bestPenalty) {
                $bestPenalty = $p;
                $bestMask = $mask;
            }
        }
        $this->m = $base;
        $this->applyMask($bestMask);
        $this->drawFormatBits($bestMask);
    }

    /** Data + error-correction codewords, interleaved. @return list<int> */
    private function codewords(string $text): array
    {
        [$ecLen, $b1, $d1, $b2, $d2] = self::EC[$this->level][$this->version];
        $dataCap = $b1 * $d1 + $b2 * $d2;

        $bits = '0100' . str_pad(decbin(strlen($text)), $this->version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($text) as $ch) {
            $bits .= str_pad(decbin(ord($ch)), 8, '0', STR_PAD_LEFT);
        }
        if ($text === '') {
            $bits = '0100' . str_repeat('0', $this->version < 10 ? 8 : 16);
        }
        $bits .= str_repeat('0', min(4, $dataCap * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $data = array_map('bindec', str_split($bits, 8));
        for ($pad = 0; count($data) < $dataCap; $pad ^= 1) {
            $data[] = $pad ? 0x11 : 0xEC;
        }

        // Split into blocks and compute Reed-Solomon error correction per block.
        $blocks = [];
        $offset = 0;
        foreach ([[$b1, $d1], [$b2, $d2]] as [$count, $len]) {
            for ($i = 0; $i < $count; $i++) {
                $chunk = array_slice($data, $offset, $len);
                $offset += $len;
                $blocks[] = [$chunk, self::reedSolomon($chunk, $ecLen)];
            }
        }
        $out = [];
        $maxData = max($d1, $d2);
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as [$d]) {
                if ($i < count($d)) {
                    $out[] = $d[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($blocks as [, $ec]) {
                $out[] = $ec[$i];
            }
        }
        return $out;
    }

    private static function initGf(): void
    {
        if (self::$exp) {
            return;
        }
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = $x;
            self::$log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$exp[$i] = self::$exp[$i - 255];
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::$exp[self::$log[$a] + self::$log[$b]];
    }

    /** @param list<int> $data @return list<int> */
    private static function reedSolomon(array $data, int $ecLen): array
    {
        self::initGf();
        // Generator polynomial (x - a^0)(x - a^1)...(x - a^(ecLen-1)), highest degree first.
        $gen = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gfMul($coef, self::$exp[$i]);
            }
            $gen = $next;
        }
        $rem = array_fill(0, $ecLen, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $rem[0];
            array_shift($rem);
            $rem[] = 0;
            for ($j = 0; $j < $ecLen; $j++) {
                $rem[$j] ^= self::gfMul($gen[$j + 1], $factor);
            }
        }
        return $rem;
    }

    private function set(int $x, int $y, bool $dark, bool $isFunction = true): void
    {
        $this->m[$y][$x] = $dark;
        if ($isFunction) {
            $this->fn[$y][$x] = true;
        }
    }

    private function drawFunctionPatterns(): void
    {
        $n = $this->size;
        // Timing patterns.
        for ($i = 0; $i < $n; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        // Finder patterns with separators.
        foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) {
                        continue;
                    }
                    $dist = max(abs($dx), abs($dy));
                    $this->set($x, $y, $dist !== 2 && $dist !== 4);
                }
            }
        }
        // Alignment patterns (not over finders).
        $pos = self::ALIGN[$this->version];
        $last = count($pos) - 1;
        foreach ($pos as $i => $ay) {
            foreach ($pos as $j => $ax) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        // Reserve format areas (drawn later) and the dark module.
        $this->drawFormatBits(0);
        $this->set(8, $n - 8, true);
        // Version information (versions 7+).
        if ($this->version >= 7) {
            $rem = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($this->version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $n - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $n = $this->size;
        $data = (self::EC_BITS[$this->level] << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($bits >> $i) & 1) === 1;
        // Around the top-left finder.
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        // Split copy beside the other two finders.
        for ($i = 0; $i < 8; $i++) {
            $this->set($n - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $n - 15 + $i, $bit($i));
        }
        $this->set(8, $n - 8, true);
    }

    /** @param list<int> $codewords */
    private function placeData(array $codewords): void
    {
        $n = $this->size;
        $bits = [];
        foreach ($codewords as $cw) {
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = (($cw >> $b) & 1) === 1;
            }
        }
        $total = count($bits);
        $i = 0;
        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $n; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $n - 1 - $vert : $vert;
                    if (!$this->fn[$y][$x]) {
                        // Remainder bits (beyond the codewords) stay light.
                        $this->m[$y][$x] = $i < $total ? $bits[$i] : false;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        $n = $this->size;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($this->fn[$y][$x]) {
                    continue;
                }
                $flip = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    7 => ((($x + $y) % 2) + (($x * $y) % 3)) % 2 === 0,
                };
                if ($flip) {
                    $this->m[$y][$x] = !$this->m[$y][$x];
                }
            }
        }
    }

    /** Standard mask penalty (rules 1-4). */
    private function penalty(): int
    {
        $n = $this->size;
        $p = 0;
        $m = $this->m;
        // Rule 1: runs of 5+ same-colour modules in rows and columns.
        for ($a = 0; $a < $n; $a++) {
            foreach ([true, false] as $rows) {
                $run = 1;
                for ($b = 1; $b < $n; $b++) {
                    $cur = $rows ? $m[$a][$b] : $m[$b][$a];
                    $prev = $rows ? $m[$a][$b - 1] : $m[$b - 1][$a];
                    if ($cur === $prev) {
                        $run++;
                    } else {
                        if ($run >= 5) {
                            $p += $run - 2;
                        }
                        $run = 1;
                    }
                }
                if ($run >= 5) {
                    $p += $run - 2;
                }
            }
        }
        // Rule 2: 2x2 blocks of one colour.
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $p += 3;
                }
            }
        }
        // Rule 3: finder-like patterns 1:1:3:1:1 with 4 light modules on a side.
        $pat1 = [true, false, true, true, true, false, true, false, false, false, false];
        $pat2 = array_reverse($pat1);
        for ($a = 0; $a < $n; $a++) {
            for ($b = 0; $b <= $n - 11; $b++) {
                foreach ([true, false] as $rows) {
                    $match1 = $match2 = true;
                    for ($k = 0; $k < 11; $k++) {
                        $v = $rows ? $m[$a][$b + $k] : $m[$b + $k][$a];
                        $match1 = $match1 && $v === $pat1[$k];
                        $match2 = $match2 && $v === $pat2[$k];
                    }
                    if ($match1) {
                        $p += 40;
                    }
                    if ($match2) {
                        $p += 40;
                    }
                }
            }
        }
        // Rule 4: balance of dark and light.
        $dark = 0;
        foreach ($m as $row) {
            foreach ($row as $v) {
                $dark += $v ? 1 : 0;
            }
        }
        $pct = $dark * 100 / ($n * $n);
        $p += (int) (floor(abs($pct - 50) / 5) * 10);
        return $p;
    }
}
