<?php

namespace App\Twig;

use App\Theme\ThemeCatalog;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Expone el catálogo de temas al layout sin duplicar los valores en las
 * plantillas ni depender de que cada controlador pase los mismos datos.
 */
final class ThemeCatalogExtension extends AbstractExtension
{
    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('theme_presets', static fn (): array => ThemeCatalog::PRESETS),
            new TwigFunction('theme_style_labels', static fn (): array => ThemeCatalog::STYLE_LABELS),
            new TwigFunction('theme_preset_label', static fn (string $preset): string => ThemeCatalog::labelForPreset($preset)),
            new TwigFunction('theme_style_label', static fn (string $style): string => ThemeCatalog::labelForStyle($style)),
        ];
    }
}
