<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ImageThumbnailService
{
    private const MAX_EDGE = 96;

    public function url(?string $path, int $maxEdge = self::MAX_EDGE): ?string
    {
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $thumb = $this->relativePath($path, $maxEdge);

        if (! Storage::disk('public')->exists($thumb) && ! $this->write($path, $thumb, $maxEdge)) {
            return asset('storage/'.$path);
        }

        return asset('storage/'.$thumb);
    }

    public function delete(?string $path, int $maxEdge = self::MAX_EDGE): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        Storage::disk('public')->delete($this->relativePath($path, $maxEdge));
    }

    private function relativePath(string $path, int $maxEdge): string
    {
        $info = pathinfo($path);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return 'thumbs/'.$maxEdge.'/'.$directory.$info['filename'].'.jpg';
    }

    private function write(string $source, string $destination, int $maxEdge): bool
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return false;
        }

        $bytes = Storage::disk('public')->get($source);

        if (! is_string($bytes) || $bytes === '') {
            return false;
        }

        set_error_handler(static fn (): bool => true);

        try {
            $image = imagecreatefromstring($bytes);
        } finally {
            restore_error_handler();
        }

        if ($image === false) {
            return false;
        }

        $image = $this->applyOrientation($image, $bytes);
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width < 1 || $height < 1 || ($width * $height) > 24_000_000) {
            imagedestroy($image);

            return false;
        }

        $scale = min(1, $maxEdge / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($canvas === false) {
            imagedestroy($image);

            return false;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($image);

        ob_start();
        $written = imagejpeg($canvas, null, 75);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);

        if ($written !== true || ! is_string($jpeg) || $jpeg === '') {
            return false;
        }

        return Storage::disk('public')->put($destination, $jpeg);
    }

    private function applyOrientation(\GdImage $image, string $bytes): \GdImage
    {
        $orientation = $this->jpegOrientation($bytes);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };

        if ($angle === null) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private function jpegOrientation(string $bytes): int
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return 1;
        }

        $temporary = tempnam(sys_get_temp_dir(), 'img');

        if ($temporary === false) {
            return 1;
        }

        file_put_contents($temporary, $bytes);

        set_error_handler(static fn (): bool => true);

        try {
            $exif = exif_read_data($temporary) ?: [];
        } finally {
            restore_error_handler();
            unlink($temporary);
        }

        return (int) ($exif['Orientation'] ?? 1);
    }
}
