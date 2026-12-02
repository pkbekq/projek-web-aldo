<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageOptimizer
{
    /**
     * Lebar maksimum gambar utama (piksel).
     */
    public const MAX_WIDTH = 1920;

    /**
     * Lebar maksimum thumbnail untuk grid galeri.
     */
    public const THUMB_WIDTH = 720;

    /**
     * Kualitas WebP (0-100).
     */
    public const QUALITY = 82;

    /**
     * Simpan gambar unggahan, dikompres dan di-resize otomatis.
     *
     * @return string path relatif pada disk "public"
     */
    public function store(UploadedFile $file, string $directory = 'photos'): string
    {
        return $this->storeFromPath(
            $file->getRealPath(),
            $directory,
            $file->getMimeType() === 'image/jpeg',
        );
    }

    /**
     * Simpan gambar dari path lokal (dipakai juga oleh seeder).
     */
    public function storeFromPath(string $sourcePath, string $directory = 'photos', bool $readExif = false): string
    {
        $contents = @file_get_contents($sourcePath);

        if ($contents === false) {
            throw new RuntimeException('File gambar tidak dapat dibaca.');
        }

        $image = @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Format gambar tidak didukung.');
        }

        if ($readExif && function_exists('exif_read_data')) {
            $image = $this->applyExifOrientation($image, $sourcePath);
        }

        $directory = trim($directory, '/');
        $fileName = Str::uuid()->toString().'.webp';

        try {
            Storage::disk('public')->put(
                "{$directory}/{$fileName}",
                $this->encode($image, self::MAX_WIDTH),
            );

            Storage::disk('public')->put(
                "{$directory}/thumbs/{$fileName}",
                $this->encode($image, self::THUMB_WIDTH),
            );
        } finally {
            imagedestroy($image);
        }

        return "{$directory}/{$fileName}";
    }

    /**
     * Hapus gambar utama beserta thumbnail-nya.
     */
    public function delete(?string $imagePath): void
    {
        if (! $imagePath) {
            return;
        }

        $directory = dirname($imagePath);
        $fileName = basename($imagePath);

        Storage::disk('public')->delete([
            $imagePath,
            ($directory === '.' ? '' : $directory.'/').'thumbs/'.$fileName,
        ]);
    }

    /**
     * Encode gambar menjadi WebP, di-resize bila melebihi lebar maksimum.
     */
    protected function encode(GdImage $image, int $maxWidth): string
    {
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $maxWidth) {
            $resized = imagescale(
                $image,
                $maxWidth,
                (int) round($height * ($maxWidth / $width)),
                IMG_BICUBIC,
            );

            if ($resized instanceof GdImage) {
                $image = $resized;
            }
        }

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $data = ob_get_clean();

        if ($data === false || $data === '') {
            throw new RuntimeException('Gambar gagal dikompres.');
        }

        return $data;
    }

    /**
     * Putar gambar sesuai orientasi EXIF dari kamera ponsel.
     */
    protected function applyExifOrientation(GdImage $image, string $sourcePath): GdImage
    {
        $exif = @exif_read_data($sourcePath);

        if (! is_array($exif) || empty($exif['Orientation'])) {
            return $image;
        }

        $rotated = match ((int) $exif['Orientation']) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
