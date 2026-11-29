<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Guarda las fotos de perfil en public/uploads/perfiles y resuelve la ruta
 * pública tanto para imágenes subidas como para URLs externas.
 */
final readonly class ProfilePhotoStorage
{
    private const PUBLIC_PREFIX = '/uploads/perfiles/';

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function upload(?UploadedFile $file, ?string $currentPath, string $prefix = 'perfil'): ?string
    {
        if (null === $file || !$file->isValid()) {
            return $currentPath;
        }

        $directory = $this->targetDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('No se pudo crear el directorio de fotos de perfil.');
        }

        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $fileName = sprintf('%s-%s.%s', $prefix, bin2hex(random_bytes(10)), $extension);
        $file->move($directory, $fileName);

        $this->removePrevious($currentPath, $directory);

        return self::PUBLIC_PREFIX.$fileName;
    }

    public function publicPath(?string $storedPath): ?string
    {
        if (!$storedPath) {
            return null;
        }

        if (str_starts_with($storedPath, 'http://')
            || str_starts_with($storedPath, 'https://')
            || str_starts_with($storedPath, 'data:image')
            || str_starts_with($storedPath, '/')) {
            return $storedPath;
        }

        // EasyAdmin guarda solo el nombre del archivo; el formulario propio
        // guarda la ruta pública completa. Ambos viven en el mismo directorio.
        return self::PUBLIC_PREFIX.$storedPath;
    }

    private function targetDirectory(): string
    {
        return $this->projectDir.'/public/uploads/perfiles';
    }

    private function removePrevious(?string $currentPath, string $directory): void
    {
        $path = $this->publicPath($currentPath);
        if (null === $path || !str_starts_with($path, self::PUBLIC_PREFIX)) {
            return;
        }

        $realDirectory = realpath($directory);
        $file = realpath($this->projectDir.'/public'.$path);
        if (false === $realDirectory || false === $file) {
            return;
        }

        if (is_file($file) && str_starts_with($file, $realDirectory.\DIRECTORY_SEPARATOR)) {
            unlink($file);
        }
    }
}
