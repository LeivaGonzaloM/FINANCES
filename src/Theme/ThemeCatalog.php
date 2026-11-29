<?php

namespace App\Theme;

/**
 * Catálogo único de apariencias. Los temas precargados y el generador aleatorio
 * viven aquí para que Twig, la API y las pruebas usen exactamente los mismos
 * valores válidos.
 */
final class ThemeCatalog
{
    public const STYLE_KEYS = ['glass', 'solid', 'outline', 'aurora', 'neon'];

    /** @var array<string, string> */
    public const STYLE_LABELS = [
        'glass' => 'Cristal',
        'solid' => 'Sólido',
        'outline' => 'Contorno',
        'aurora' => 'Aurora',
        'neon' => 'Neón',
    ];

    /** @var array<string, array{label: string, description: string, config: array<string, string|int>}> */
    public const PRESETS = [
        'esmeralda' => [
            'label' => 'Esmeralda',
            'description' => 'Cristal suave con acento dorado',
            'config' => [
                'primary' => '#10b981',
                'secondary' => '#d4af37',
                'bg' => '#040709',
                'preset' => 'esmeralda',
                'mode' => 'dark',
                'neon' => '#d4af37',
                'glass' => 22,
                'glow' => 45,
                'aurora' => 55,
                'style' => 'glass',
                'radius' => 60,
            ],
        ],
        'violeta' => [
            'label' => 'Violeta',
            'description' => 'Aurora intensa y bordes difusos',
            'config' => [
                'primary' => '#3b82f6',
                'secondary' => '#a855f7',
                'bg' => '#050814',
                'preset' => 'violeta',
                'mode' => 'dark',
                'neon' => '#a855f7',
                'glass' => 34,
                'glow' => 68,
                'aurora' => 88,
                'style' => 'aurora',
                'radius' => 78,
            ],
        ],
        'rosa' => [
            'label' => 'Rosa',
            'description' => 'Contorno definido y cristal contenido',
            'config' => [
                'primary' => '#f43f5e',
                'secondary' => '#fb923c',
                'bg' => '#0c0507',
                'preset' => 'rosa',
                'mode' => 'dark',
                'neon' => '#fb7185',
                'glass' => 8,
                'glow' => 72,
                'aurora' => 32,
                'style' => 'outline',
                'radius' => 42,
            ],
        ],
        'cian' => [
            'label' => 'Cian neón',
            'description' => 'Bordes luminosos y esquinas amplias',
            'config' => [
                'primary' => '#22d3ee',
                'secondary' => '#6366f1',
                'bg' => '#04070d',
                'preset' => 'cian',
                'mode' => 'dark',
                'neon' => '#22d3ee',
                'glass' => 18,
                'glow' => 92,
                'aurora' => 45,
                'style' => 'neon',
                'radius' => 88,
            ],
        ],
        'obsidiana' => [
            'label' => 'Obsidiana',
            'description' => 'Superficies sólidas, minimalista y sobrio',
            'config' => [
                'primary' => '#94a3b8',
                'secondary' => '#d4af37',
                'bg' => '#080a0c',
                'preset' => 'obsidiana',
                'mode' => 'dark',
                'neon' => '#b6c2cf',
                'glass' => 0,
                'glow' => 24,
                'aurora' => 12,
                'style' => 'solid',
                'radius' => 24,
            ],
        ],
        'lino' => [
            'label' => 'Lino',
            'description' => 'Modo claro cálido con cristal ligero',
            'config' => [
                'primary' => '#0f766e',
                'secondary' => '#b45309',
                'bg' => '#f7f4ec',
                'preset' => 'lino',
                'mode' => 'light',
                'neon' => '#b45309',
                'glass' => 38,
                'glow' => 30,
                'aurora' => 28,
                'style' => 'glass',
                'radius' => 72,
            ],
        ],
    ];

    /** @var list<string> */
    public const PRESET_KEYS = [
        'custom',
        'aleatoria',
        'esmeralda',
        'violeta',
        'rosa',
        'cian',
        'obsidiana',
        'lino',
    ];

    public static function labelForPreset(string $preset): string
    {
        return self::PRESETS[$preset]['label'] ?? match ($preset) {
            'aleatoria' => 'Aleatoria',
            'custom' => 'Personalizada',
            default => ucfirst($preset),
        };
    }

    public static function labelForStyle(string $style): string
    {
        return self::STYLE_LABELS[$style] ?? ucfirst($style);
    }

    /**
     * @return array<string, string|int>
     */
    public static function random(): array
    {
        $mode = 1 === random_int(0, 1) ? 'light' : 'dark';
        $hue = random_int(0, 359);

        $primary = self::hslToHex($hue, random_int(55, 85), $mode === 'light' ? 38 : 58);
        $secondary = self::hslToHex(($hue + random_int(25, 70)) % 360, random_int(45, 80), $mode === 'light' ? 45 : 62);
        $neon = self::hslToHex(($hue + random_int(140, 220)) % 360, random_int(60, 95), $mode === 'light' ? 42 : 60);
        // En claro se mantiene el fondo base de la app para no perder contraste;
        // el color cambiante lo aportan los acentos y las superficies.
        $bg = $mode === 'light' ? '#f7f4ec' : self::hslToHex($hue, 28, 6);

        $styles = self::STYLE_KEYS;

        return [
            'primary' => $primary,
            'secondary' => $secondary,
            'bg' => $bg,
            'preset' => 'aleatoria',
            'mode' => $mode,
            'neon' => $neon,
            'glass' => random_int(0, 100),
            'glow' => random_int(10, 100),
            'aurora' => random_int(0, 100),
            'style' => $styles[array_rand($styles)],
            'radius' => random_int(10, 100),
        ];
    }

    private static function hslToHex(int $h, int $s, int $l): string
    {
        $s /= 100;
        $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        $rgb = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        $hex = '';
        foreach ($rgb as $channel) {
            $hex .= str_pad(dechex((int) round(($channel + $m) * 255)), 2, '0', \STR_PAD_LEFT);
        }

        return '#'.$hex;
    }
}
