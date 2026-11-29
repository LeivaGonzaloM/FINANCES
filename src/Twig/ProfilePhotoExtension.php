<?php

namespace App\Twig;

use App\Service\ProfilePhotoStorage;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Normaliza la foto guardada para que funcione igual si es una URL externa,
 * una ruta pública completa o solo el nombre de archivo que guarda EasyAdmin.
 */
final class ProfilePhotoExtension extends AbstractExtension
{
    public function __construct(
        private readonly ProfilePhotoStorage $photos,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('avatar_path', [$this->photos, 'publicPath']),
        ];
    }
}
