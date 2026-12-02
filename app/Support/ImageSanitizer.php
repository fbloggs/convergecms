<?php

namespace App\Support;

use RuntimeException;

/**
 * Re-encodes an uploaded raster image in place with GD, which writes only
 * pixel data. That strips EXIF (GPS location, camera serial, timestamps),
 * XMP, IPTC and comments, and destroys anything appended to or hidden inside
 * the file (e.g. a PHP payload in a GIF/JPEG polyglot).
 *
 * JPEG EXIF orientation is applied to the pixels first, so phone photos don't
 * turn sideways once the orientation tag is gone.
 *
 * Trade-offs: animated GIFs are left untouched (GD would keep only the first
 * frame, and GIF has no EXIF); embedded ICC colour profiles are dropped, so
 * wide-gamut photos may shift colour very slightly.
 */
class ImageSanitizer
{
    /** Refuse anything larger before decoding: GD needs ~5 bytes per pixel. */
    public const MAX_PIXELS = 40_000_000;

    protected const JPEG_QUALITY = 90;

    protected const WEBP_QUALITY = 90;

    /**
     * @throws RuntimeException when the file isn't a decodable, supported image.
     */
    public function sanitize(string $path): void
    {
        $info = @getimagesize($path);

        if ($info === false) {
            throw new RuntimeException('The file is not a readable image.');
        }

        [$width, $height, $type] = $info;

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('The image is too large (maximum 40 megapixels).');
        }

        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image type.');
        }

        if ($type === IMAGETYPE_GIF && $this->isAnimatedGif($path)) {
            return;
        }

        $this->withEnoughMemory($width * $height, function () use ($path, $type) {
            $image = @imagecreatefromstring((string) file_get_contents($path));

            if ($image === false) {
                throw new RuntimeException($type === IMAGETYPE_WEBP
                    ? 'The image could not be processed (animated WebP is not supported).'
                    : 'The image could not be processed.');
            }

            if ($type === IMAGETYPE_JPEG) {
                $image = $this->applyExifOrientation($image, $path);
            }

            $this->write($image, $path, $type);
        });
    }

    protected function write(\GdImage $image, string $path, int $type): void
    {
        $tmp = $path.'.sanitizing';

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $tmp, self::JPEG_QUALITY),
            IMAGETYPE_PNG  => imagepng($image, $tmp, 6),
            IMAGETYPE_GIF  => imagegif($image, $tmp),
            IMAGETYPE_WEBP => imagewebp($image, $tmp, self::WEBP_QUALITY),
        };

        if (! $ok || ! rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException('The image could not be saved.');
        }

        clearstatcache(true, $path);
    }

    protected function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        // imagerotate() turns counter-clockwise; 270 = 90° clockwise.
        $steps = match ($orientation) {
            2 => [['flip', IMG_FLIP_HORIZONTAL]],
            3 => [['rotate', 180]],
            4 => [['flip', IMG_FLIP_VERTICAL]],
            5 => [['rotate', 270], ['flip', IMG_FLIP_HORIZONTAL]],
            6 => [['rotate', 270]],
            7 => [['rotate', 90], ['flip', IMG_FLIP_HORIZONTAL]],
            8 => [['rotate', 90]],
            default => [],
        };

        foreach ($steps as [$op, $arg]) {
            if ($op === 'flip') {
                imageflip($image, $arg);
            } else {
                $image = imagerotate($image, $arg, 0);
            }
        }

        return $image;
    }

    /** An animated GIF has more than one Graphic Control Extension block. */
    protected function isAnimatedGif(string $path): bool
    {
        return preg_match_all('/\x00\x21\xF9\x04.{4}\x00[\x2C\x21]/s', (string) file_get_contents($path)) > 1;
    }

    /** Raise the memory limit for this decode only (a rotation briefly holds two copies). */
    protected function withEnoughMemory(int $pixels, callable $work): void
    {
        $previous = ini_get('memory_limit');
        $needed = 64 * 1024 * 1024 + $pixels * 5 * 2;

        if ($previous !== '-1' && $this->bytes($previous) < $needed) {
            ini_set('memory_limit', (string) $needed);
        }

        try {
            $work();
        } finally {
            ini_set('memory_limit', $previous);
        }
    }

    protected function bytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
