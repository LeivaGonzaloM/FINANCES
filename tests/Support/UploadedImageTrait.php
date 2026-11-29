<?php

namespace App\Tests\Support;

trait UploadedImageTrait
{
    /**
     * Crea un PNG 1x1 válido para simular una subida real desde el dispositivo.
     */
    private function createTemporaryPng(string $prefix = 'finances'): string
    {
        $path = sys_get_temp_dir().'/'.$prefix.'-'.bin2hex(random_bytes(6)).'.png';
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        ));

        return $path;
    }

    private function removeTemporaryFile(?string $path): void
    {
        if ($path && is_file($path)) {
            unlink($path);
        }
    }

    private function removeUploadedPhoto(?string $publicPath): void
    {
        if (!$publicPath || !str_starts_with($publicPath, '/uploads/perfiles/')) {
            return;
        }

        $file = \dirname(__DIR__, 2).'/public'.$publicPath;
        if (is_file($file)) {
            unlink($file);
        }
    }
}
