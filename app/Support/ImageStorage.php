<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageStorage
{
    private const MAX_WIDTH = 1600;

    private const QUALITY = 82;

    /**
     * Simpan gambar ke disk public; jika ekstensi GD aktif, resize proporsional
     * (lebar maksimal 1600px) dan kompres ke WebP atau JPEG.
     *
     * @return array{path: string, width: int, height: int}
     */
    public static function storePublic(UploadedFile $file, string $directory): array
    {
        $realPath = $file->getRealPath();
        $size = $realPath ? @getimagesize($realPath) : false;

        if ($size === false) {
            throw new \InvalidArgumentException('Berkas gambar tidak valid.');
        }

        $origWidth = (int) $size[0];
        $origHeight = (int) $size[1];

        if (! extension_loaded('gd')) {
            return [
                'path' => $file->store($directory, 'public'),
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        $compressed = self::compressWithGd($realPath, (int) $size[2]);
        if ($compressed === null) {
            return [
                'path' => $file->store($directory, 'public'),
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        $path = trim($directory, '/').'/'.Str::ulid().'.'.$compressed['ext'];
        Storage::disk('public')->put($path, $compressed['bytes']);

        return [
            'path' => $path,
            'width' => $compressed['width'],
            'height' => $compressed['height'],
        ];
    }

    /**
     * @return array{bytes: string, ext: string, width: int, height: int}|null
     */
    private static function compressWithGd(string $realPath, int $imageType): ?array
    {
        $raw = @file_get_contents($realPath);
        if ($raw === false) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if (! $image instanceof \GdImage) {
            return null;
        }

        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($realPath);
            $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $rotated = @imagerotate($image, $angle, 0);
                if ($rotated instanceof \GdImage) {
                    $image = $rotated;
                }
            }
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > self::MAX_WIDTH) {
            $targetHeight = max(1, (int) round($height * (self::MAX_WIDTH / $width)));
            $canvas = imagecreatetruecolor(self::MAX_WIDTH, $targetHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, self::MAX_WIDTH, $targetHeight, $transparent);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, self::MAX_WIDTH, $targetHeight, $width, $height);
            $image = $canvas;
            $width = self::MAX_WIDTH;
            $height = $targetHeight;
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }

        ob_start();
        $ext = null;
        if (function_exists('imagewebp') && @imagewebp($image, null, self::QUALITY)) {
            $ext = 'webp';
        } elseif (function_exists('imagejpeg') && @imagejpeg($image, null, self::QUALITY)) {
            $ext = 'jpg';
        }
        $bytes = ob_get_clean();

        if ($ext === null || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        return [
            'bytes' => $bytes,
            'ext' => $ext,
            'width' => $width,
            'height' => $height,
        ];
    }
}
