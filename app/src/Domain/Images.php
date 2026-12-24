<?php
declare(strict_types=1);

namespace SPM\Domain;

/**
 * Image upload processing with GD (+ EXIF for rotation).
 *
 * Every accepted image is:
 *  1. checked by its actual content (JPEG or PNG only; nothing else),
 *  2. limited to 10 MB as uploaded and 40 megapixels,
 *  3. turned the right way up using the camera's orientation data,
 *  4. resized (photos: longest side 1600 px),
 *  5. fully re-encoded into a new file, which drops ALL metadata (GPS location, dates,
 *     device details, editing software, comments),
 *  6. saved under a random name; the upload itself is deleted.
 */
final class Images
{
    public const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;
    public const MAX_PIXELS = 40_000_000;
    public const PHOTO_MAX_EDGE = 1600;
    public const JPEG_QUALITY = 82;

    /**
     * Validate an uploaded file and load it as a GD image, upright.
     * @return array{img:\GdImage,type:string} type = "jpeg"|"png"
     * @throws \DomainException with a message suitable for the user
     */
    public static function load(array $upload): array
    {
        $err = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new \DomainException('That file is larger than this server accepts (' . self::maxUploadLabel() . ').');
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '') && !defined('SPM_TESTING')) {
            throw new \DomainException('The upload did not arrive. Please try again.');
        }
        $tmp = (string) $upload['tmp_name'];
        $size = filesize($tmp);
        if ($size === false || $size > self::MAX_UPLOAD_BYTES) {
            throw new \DomainException('That file is larger than 10 MB.');
        }
        $info = @getimagesize($tmp);
        $head = (string) file_get_contents($tmp, false, null, 0, 8);
        $isJpeg = str_starts_with($head, "\xFF\xD8\xFF") && ($info[2] ?? 0) === IMAGETYPE_JPEG;
        $isPng = $head === "\x89PNG\r\n\x1A\n" && ($info[2] ?? 0) === IMAGETYPE_PNG;
        if (!$isJpeg && !$isPng) {
            throw new \DomainException('Only JPEG and PNG images can be uploaded.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS || $info[0] < 1 || $info[1] < 1) {
            throw new \DomainException('That image has too many pixels. Please use a smaller image.');
        }
        self::ensureMemory($info[0] * $info[1]);
        $img = $isJpeg ? @imagecreatefromjpeg($tmp) : @imagecreatefrompng($tmp);
        if (!$img) {
            throw new \DomainException('That image could not be read. It may be damaged.');
        }
        if ($isJpeg) {
            $img = self::orient($img, $tmp);
        }
        return ['img' => $img, 'type' => $isJpeg ? 'jpeg' : 'png'];
    }

    /** The largest upload that can work here: our 10 MB limit or the server's own, whichever is smaller. */
    public static function maxUploadBytes(): int
    {
        $limits = [self::MAX_UPLOAD_BYTES];
        foreach (['upload_max_filesize', 'post_max_size'] as $k) {
            $v = ini_parse_quantity((string) ini_get($k));
            if ($v > 0) {
                $limits[] = $v;
            }
        }
        return min($limits);
    }

    public static function maxUploadLabel(): string
    {
        return rtrim(rtrim(number_format(self::maxUploadBytes() / 1048576, 1), '0'), '.') . ' MB';
    }

    /** Large photos need memory to open and turn. Ask for more, or explain instead of crashing. */
    private static function ensureMemory(int $pixels): void
    {
        $need = memory_get_usage() + $pixels * 11 + 24 * 1048576; // two full copies plus a working margin
        $have = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($have > 0 && $have < $need) {
            @ini_set('memory_limit', (string) $need);
            if (ini_parse_quantity((string) ini_get('memory_limit')) < $need) {
                throw new \DomainException('That photo is too large for this server to process. Make it smaller (for example, email it to yourself as “medium”) and try again.');
            }
        }
    }

    /** Apply EXIF orientation so the picture is upright (before metadata is dropped). */
    private static function orient(\GdImage $img, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $o = (int) ($exif['Orientation'] ?? 1);
        $map = [3 => [180, false], 6 => [-90, false], 8 => [90, false], 2 => [0, true], 4 => [180, true], 5 => [-90, true], 7 => [90, true]];
        if (!isset($map[$o])) {
            return $img;
        }
        [$angle, $flip] = $map[$o];
        if ($flip) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }
        if ($angle !== 0) {
            $rot = imagerotate($img, $angle, 0);
            if ($rot) {
                $img = $rot;
            }
        }
        return $img;
    }

    /** Scale so the longest side is at most $maxEdge (never enlarges). */
    public static function fit(\GdImage $img, int $maxEdge): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxEdge / max($w, $h));
        if ($scale >= 1) {
            return $img;
        }
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        return self::resample($img, $nw, $nh, 0, 0, $w, $h);
    }

    /** Scale and crop to exactly $w x $h, keeping the centre (like CSS "cover"). */
    public static function cover(\GdImage $img, int $w, int $h): \GdImage
    {
        $sw = imagesx($img);
        $sh = imagesy($img);
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        return self::resample($img, $w, $h, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $cw, $ch);
    }

    private static function resample(\GdImage $src, int $dw, int $dh, int $sx, int $sy, int $sw, int $sh): \GdImage
    {
        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);
        return $dst;
    }

    /**
     * Save a new file with a random name in $dir; returns the file name.
     * PNGs with transparency stay PNG; everything else is saved as JPEG.
     */
    public static function save(\GdImage $img, string $dir, string $preferType = 'jpeg'): string
    {
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create image folder.');
        }
        $usePng = $preferType === 'png' && self::hasTransparency($img);
        $name = bin2hex(random_bytes(12)) . ($usePng ? '.png' : '.jpg');
        $path = $dir . '/' . $name;
        if ($usePng) {
            imagesavealpha($img, true);
            imagepng($img, $path, 6);
        } else {
            $flat = self::flatten($img);
            imageinterlace($flat, true);
            imagejpeg($flat, $path, self::JPEG_QUALITY);
        }
        @chmod($path, 0640);
        return $name;
    }

    /** Paint onto white (JPEG has no transparency). */
    private static function flatten(\GdImage $img): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
        return $out;
    }

    private static function hasTransparency(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $step = max(1, (int) (max($w, $h) / 64));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    /** A copy blended toward white (used behind printed text). */
    public static function wash(\GdImage $img, float $amount): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $out = imagecreatetruecolor($w, $h);
        imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
        $white = imagecreatetruecolor($w, $h);
        imagefill($white, 0, 0, imagecolorallocate($white, 255, 255, 255));
        imagecopymerge($out, $white, 0, 0, 0, 0, $w, $h, (int) round($amount * 100));
        return $out;
    }
}
