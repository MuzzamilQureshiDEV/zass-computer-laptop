<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Converts uploaded images to WebP (max 1200px) and creates a 480px
 * thumbnail next to it ("photo.webp" + "photo-sm.webp"). Uses GD, which
 * is available on Hostinger shared hosting.
 */
class ImageOptimizer
{
    public const LARGE = 1200;
    public const SMALL = 480;

    /** Returns the new (webp) relative path on the public disk. */
    public static function process(?string $path, bool $removeBg = false): ?string
    {
        if (! $path || ! function_exists('imagewebp')) {
            return $path;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return $path;
        }

        // Already processed?
        if (Str::endsWith($path, '.webp') && $disk->exists(self::thumb($path))) {
            return $path;
        }

        $full = $disk->path($path);
        $src = self::load($full);
        if (! $src) {
            return $path;
        }

        if ($removeBg) {
            $src = self::removeWhiteBackground($src);
        }

        $target = preg_replace('/\.[a-z0-9]+$/i', '', $path).'.webp';
        self::save($src, $disk->path($target), self::LARGE, 82);
        self::save($src, $disk->path(self::thumb($target)), self::SMALL, 78);
        imagedestroy($src);

        if ($target !== $path) {
            $disk->delete($path);
        }

        return $target;
    }

    public static function thumb(string $path): string
    {
        return preg_replace('/\.webp$/i', '-sm.webp', $path);
    }

    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }
        Storage::disk('public')->delete([$path, self::thumb($path)]);
    }

    /**
     * Makes a plain white (or near-white) background transparent.
     * Flood-fills from the image edges, so white parts *inside* the product
     * (labels, keys, a white laptop lid) are kept. Does nothing unless most
     * of the border is white, so ordinary photos are left alone.
     */
    public static function removeWhiteBackground(\GdImage $src): \GdImage
    {
        // Work at display size; keeps this fast on shared hosting.
        $w0 = imagesx($src);
        $h0 = imagesy($src);
        $scale = min(1, self::LARGE / max($w0, $h0));
        $w = max(1, (int) round($w0 * $scale));
        $h = max(1, (int) round($h0 * $scale));

        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagecopyresampled($img, $src, 0, 0, 0, 0, $w, $h, $w0, $h0);

        $isBg = function (int $x, int $y) use ($img): bool {
            $c = imagecolorat($img, $x, $y);
            $a = ($c >> 24) & 0x7F;
            if ($a > 100) {
                return true; // already transparent
            }
            $r = ($c >> 16) & 0xFF;
            $g = ($c >> 8) & 0xFF;
            $b = $c & 0xFF;

            return min($r, $g, $b) >= 232 && (max($r, $g, $b) - min($r, $g, $b)) <= 20;
        };

        // Only act on images whose border is mostly white.
        $edge = [];
        for ($x = 0; $x < $w; $x++) {
            $edge[] = [$x, 0];
            $edge[] = [$x, $h - 1];
        }
        for ($y = 1; $y < $h - 1; $y++) {
            $edge[] = [0, $y];
            $edge[] = [$w - 1, $y];
        }
        $white = 0;
        foreach ($edge as [$x, $y]) {
            $white += $isBg($x, $y) ? 1 : 0;
        }
        if ($white / max(1, count($edge)) < 0.6) {
            imagedestroy($img);

            return $src;
        }

        // Flood fill from every white edge pixel.
        $seen = str_repeat("\0", $w * $h);
        $stack = [];
        foreach ($edge as [$x, $y]) {
            $i = $y * $w + $x;
            if ($seen[$i] === "\0" && $isBg($x, $y)) {
                $seen[$i] = "\1";
                $stack[] = $i;
            }
        }
        while ($stack) {
            $i = array_pop($stack);
            $x = $i % $w;
            $y = intdiv($i, $w);
            foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as [$nx, $ny]) {
                if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                    continue;
                }
                $n = $ny * $w + $nx;
                if ($seen[$n] === "\0" && $isBg($nx, $ny)) {
                    $seen[$n] = "\1";
                    $stack[] = $n;
                }
            }
        }

        $clear = imagecolorallocatealpha($img, 255, 255, 255, 127);
        for ($i = 0, $n = $w * $h; $i < $n; $i++) {
            if ($seen[$i] === "\1") {
                imagesetpixel($img, $i % $w, intdiv($i, $w), $clear);
            }
        }

        // Soften the cut-out edge: light pixels touching the background get partly see-through.
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $i = $y * $w + $x;
                if ($seen[$i] === "\1") {
                    continue;
                }
                $touch = ($x > 0 && $seen[$i - 1] === "\1") || ($x < $w - 1 && $seen[$i + 1] === "\1")
                    || ($y > 0 && $seen[$i - $w] === "\1") || ($y < $h - 1 && $seen[$i + $w] === "\1");
                if (! $touch) {
                    continue;
                }
                $c = imagecolorat($img, $x, $y);
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                $light = min($r, $g, $b);
                if ($light > 190) {
                    $alpha = (int) round(($light - 190) / 65 * 90); // up to ~70% see-through
                    imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, $r, $g, $b, min(127, $alpha)));
                }
            }
        }

        imagedestroy($src);

        return $img;
    }

    private static function load(string $file): \GdImage|false
    {
        $info = @getimagesize($file);
        if (! $info) {
            return false;
        }

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            IMAGETYPE_GIF => @imagecreatefromgif($file),
            default => false,
        };

        if ($img && $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file);
            $img = match ($exif['Orientation'] ?? 1) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }

        return $img;
    }

    private static function save(\GdImage $src, string $dest, int $max, int $quality): void
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagewebp($dst, $dest, $quality);
        imagedestroy($dst);
    }
}
