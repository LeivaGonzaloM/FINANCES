<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Combinación de apariencia que el usuario guarda con un nombre propio.
 */
final readonly class ThemePresetDto
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim', message: 'Poné un nombre a la configuración.')]
        #[Assert\Length(max: 40, maxMessage: 'El nombre no puede superar los 40 caracteres.')]
        public string $name = '',
        #[Assert\Valid]
        public ThemeConfigDto $config = new ThemeConfigDto(),
    ) {
    }
}
