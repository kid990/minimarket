<?php

namespace App\Services\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    /**
     * Disco donde se almacenan los archivos de medios.
     */
    private function disk(): Filesystem
    {
        return Storage::disk(config('media.disk', 'public'));
    }

    /**
     * Subir imagen y generar thumbnail
     *
     * @param  string  $folder  Carpeta base (ej: 'products', 'tenants')
     * @param  int  $tenantId  ID del tenant
     * @param  int  $thumbnailSize  Lado máximo del thumbnail en px
     * @return array{original: string, thumbnail: string} Paths en el disco configurado
     */
    public function uploadImage(
        UploadedFile $file,
        string $folder,
        int $tenantId,
        int $thumbnailSize = 400
    ): array {
        $uuid = Str::uuid();
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $path = "{$folder}/tenant_{$tenantId}";
        $contents = file_get_contents($file->getRealPath());
        $options = [
            'visibility' => 'public',
            'CacheControl' => 'max-age=31536000', // 1 año
        ];

        // Subir imagen original
        $originalPath = "{$path}/{$uuid}.{$extension}";
        $this->disk()->put($originalPath, $contents, $options);

        // Generar thumbnail redimensionado (si GD no está disponible, copia el original)
        $thumbnailPath = "{$path}/{$uuid}_thumb.{$extension}";
        $thumbnail = $this->resizeImage($contents, $extension, $thumbnailSize);

        $this->disk()->put($thumbnailPath, $thumbnail ?? $contents, $options);

        return [
            'original' => $originalPath,
            'thumbnail' => $thumbnailPath,
        ];
    }

    /**
     * Redimensionar una imagen manteniendo la proporción.
     */
    private function resizeImage(string $contents, string $extension, int $size): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $size / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);

        // Conservar transparencia en PNG/WEBP
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        $transparent = imagecolorallocatealpha($thumbnail, 0, 0, 0, 127);
        imagefilledrectangle($thumbnail, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled(
            $thumbnail,
            $image,
            0,
            0,
            0,
            0,
            $newWidth,
            $newHeight,
            $width,
            $height
        );

        ob_start();

        match ($extension) {
            'png' => imagepng($thumbnail),
            'webp' => function_exists('imagewebp')
                ? imagewebp($thumbnail, null, 85)
                : imagejpeg($thumbnail, null, 85),
            default => imagejpeg($thumbnail, null, 85),
        };

        $resized = ob_get_clean();

        imagedestroy($thumbnail);
        imagedestroy($image);

        return is_string($resized) && $resized !== '' ? $resized : null;
    }

    /**
     * Eliminar imagen y thumbnail del disco
     */
    public function deleteImage(?string $originalPath, ?string $thumbnailPath = null): void
    {
        if ($originalPath && $this->disk()->exists($originalPath)) {
            $this->disk()->delete($originalPath);
        }

        if ($thumbnailPath && $this->disk()->exists($thumbnailPath)) {
            $this->disk()->delete($thumbnailPath);
        }
    }

    /**
     * Obtener URL pública de un archivo
     */
    public function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $url = $this->disk()->url($path);

        // En el disco local servimos una ruta relativa para que funcione
        // sin importar el host o el puerto con el que se acceda a la app.
        if (config('media.disk', 'public') === 'public') {
            return parse_url($url, PHP_URL_PATH) ?: $url;
        }

        return $url;
    }

    /**
     * Obtener URL firmada temporal (para contenido privado)
     */
    public function temporaryUrl(string $path, int $minutes = 60): string
    {
        return $this->disk()->temporaryUrl($path, now()->addMinutes($minutes));
    }
}
