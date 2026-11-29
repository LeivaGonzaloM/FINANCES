<?php

namespace App\Twig;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Formatea montos y los reemplaza por **** cuando el usuario activó el modo
 * privacidad. Enmascarar en el servidor evita que el número real viaje en el
 * HTML: no alcanza con ocultarlo con CSS o JavaScript.
 */
final class PrivacyExtension extends AbstractExtension
{
    private const MASK = '****';

    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('money', $this->formatMoney(...)),
            new TwigFilter('ocultar_montos', $this->maskAmounts(...)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('ocultar_montos_activo', $this->isEnabled(...)),
        ];
    }

    public function formatMoney(int|float|string|null $value, int $decimals = 2): string
    {
        if ($this->isEnabled()) {
            return self::MASK;
        }

        return number_format(is_numeric($value) ? (float) $value : 0.0, $decimals, ',', '.');
    }

    /**
     * Enmascara montos dentro de textos ya armados (avisos y etiquetas de
     * gráficos) sin tocar porcentajes ni otros números.
     */
    public function maskAmounts(?string $text): string
    {
        $text = (string) $text;
        if ('' === $text || !$this->isEnabled()) {
            return $text;
        }

        return preg_replace('/\$\s*-?[\d.,]+(?:[kKmM])?/u', '$ '.self::MASK, $text) ?? $text;
    }

    public function isEnabled(): bool
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return true === ($user->getThemeConfig()['ocultar_montos'] ?? false);
    }
}
