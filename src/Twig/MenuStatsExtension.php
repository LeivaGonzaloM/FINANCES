<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\TransactionRepository;
use App\Service\FinanceSummaryService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Métricas compactas para el menú del avatar. Todo se calcula con el usuario
 * autenticado para no filtrar datos de otras cuentas.
 */
final class MenuStatsExtension extends AbstractExtension
{
    public function __construct(
        private readonly FinanceSummaryService $summary,
        private readonly TransactionRepository $transactions,
        private readonly Security $security,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('menu_stats', [$this, 'stats']),
        ];
    }

    /**
     * @return array{
     *     patrimonio: float,
     *     ingresos: float,
     *     gastos: float,
     *     ratio: float,
     *     sparkline: string,
     *     tendencia: float,
     *     dias: int
     * }
     */
    public function stats(): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [
                'patrimonio' => 0.0,
                'ingresos' => 0.0,
                'gastos' => 0.0,
                'ratio' => 50.0,
                'sparkline' => '0,16 100,16',
                'tendencia' => 0.0,
                'dias' => 7,
            ];
        }

        $resumen = $this->summary->forUser($user, FinanceSummaryService::PERIOD_MONTH);
        $ingresos = (float) $resumen['ingresos'];
        $gastos = (float) $resumen['gastos'];
        $total = $ingresos + $gastos;

        $hoy = new \DateTimeImmutable('today');
        $netos = [];
        for ($dia = 6; $dia >= 0; --$dia) {
            $desde = $hoy->modify(sprintf('-%d days', $dia));
            $totals = $this->transactions->getTotalsForUserBetween($user, $desde, $desde->modify('+1 day'));
            $netos[] = $totals['ingreso'] - $totals['gasto'];
        }

        $min = min($netos);
        $max = max($netos);
        $span = $max - $min;
        $points = [];
        foreach ($netos as $index => $neto) {
            $x = 0 === \count($netos) - 1 ? 0 : $index * (100 / (\count($netos) - 1));
            $y = $span > 0.0 ? 27 - (($neto - $min) / $span) * 23 : 16;
            $points[] = sprintf('%s,%s', round($x, 1), round($y, 1));
        }

        $ultimo = $netos[\count($netos) - 1];
        $anterior = $netos[\count($netos) - 2] ?? 0.0;
        $tendencia = 0.0 != $anterior
            ? (($ultimo - $anterior) / abs($anterior)) * 100
            : ($ultimo > 0.0 ? 100.0 : 0.0);

        return [
            'patrimonio' => (float) $resumen['balance'],
            'ingresos' => $ingresos,
            'gastos' => $gastos,
            'ratio' => $total > 0.0 ? ($ingresos / $total) * 100 : 50.0,
            'sparkline' => implode(' ', $points),
            'tendencia' => round($tendencia, 1),
            'dias' => \count($netos),
        ];
    }
}
