<?php

namespace App\Dto;

use App\Theme\ThemeCatalog;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ThemeConfigDto
{
    public function __construct(
        #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'El color principal debe ser hexadecimal (#RRGGBB).')]
        public string $primary = '#10b981',
        #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'El color secundario debe ser hexadecimal (#RRGGBB).')]
        public string $secondary = '#d4af37',
        #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'El color de fondo debe ser hexadecimal (#RRGGBB).')]
        public string $bg = '#040709',
        #[Assert\Choice(choices: ThemeCatalog::PRESET_KEYS, message: 'El preset seleccionado no es válido.')]
        public string $preset = 'custom',
        #[Assert\Choice(choices: ['dark', 'light'], message: 'El modo seleccionado no es válido.')]
        public string $mode = 'dark',
        #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'El color neón debe ser hexadecimal (#RRGGBB).')]
        public string $neon = '#d4af37',
        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'El valor debe estar entre 0 y 100.')]
        public int $glass = 18,
        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'El valor debe estar entre 0 y 100.')]
        public int $glow = 55,
        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'El valor debe estar entre 0 y 100.')]
        public int $aurora = 60,
        #[Assert\Choice(choices: ThemeCatalog::STYLE_KEYS, message: 'El estilo de superficie no es válido.')]
        public string $style = 'glass',
        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'El valor debe estar entre 0 y 100.')]
        public int $radius = 60,
    ) {
    }

    /**
     * @return array<string, string|int>
     */
    public function toArray(): array
    {
        return [
            'primary' => $this->primary,
            'secondary' => $this->secondary,
            'bg' => $this->bg,
            'preset' => $this->preset,
            'mode' => $this->mode,
            'neon' => $this->neon,
            'glass' => $this->glass,
            'glow' => $this->glow,
            'aurora' => $this->aurora,
            'style' => $this->style,
            'radius' => $this->radius,
        ];
    }
}
