<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\TransactionRepository;

/**
 * Convierte los movimientos reales del usuario en series listas para dibujar.
 * La geometría se calcula en el servidor para que el panel funcione sin JS y
 * sin librerías de gráficos; el cliente sólo la recalcula al aplicar un
 * snapshot offline.
 */
final readonly class FinanceChartService
{
    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    private const PALETA = ['#d4af37', '#10b981', '#38bdf8', '#a78bfa', '#fb7185', '#94a3b8'];

    private const WIDTH = 720;
    private const LEFT = 56;
    private const RIGHT = 16;
    private const TOP = 18;
    private const BOTTOM = 32;
    private const RADIUS = 42;
    private const CIRCUMFERENCE = 263.89;

    public function __construct(private TransactionRepository $transactions)
    {
    }

    /**
     * @param array{gastosPorCategoria: list<array{nombre: string, total: float}>, gastos: float} $summary
     *
     * @return array{
     *     cashflow: array{hasData: bool, grid: list<array{y: float, label: string}>, points: list<array{x: float, yIngreso: float, yGasto: float, label: string, ingresos: float, gastos: float, neto: float}>, incomePath: string, expensePath: string, incomeArea: string, expenseArea: string, totalIngresos: float, totalGastos: float, promedioNeto: float, ratioAhorro: float, mesesPositivos: int, mejorMes: string},
     *     donut: array{hasData: bool, total: float, totalLabel: string, segments: list<array{label: string, total: float, porcentaje: int, color: string, dash: string, offset: string}>}
     * }
     */
    public function forUser(User $user, array $summary): array
    {
        $hoy = new \DateTimeImmutable('today');
        $inicio = $hoy->modify('first day of this month')->modify('-11 months');
        $meses = [];

        for ($i = 0; $i < 12; ++$i) {
            $mes = $inicio->modify(sprintf('+%d months', $i));
            $clave = $mes->format('Y-m');
            $meses[$clave] = [
                'label' => self::MESES[(int) $mes->format('n') - 1],
                'ingresos' => 0.0,
                'gastos' => 0.0,
            ];
        }

        foreach ($this->transactions->getCashFlowRowsForUserSince($user, $inicio) as $row) {
            $fecha = $row['fecha'];
            $clave = $fecha->format('Y-m');
            if (!isset($meses[$clave])) {
                continue;
            }

            if ('ingreso' === $row['tipo']) {
                $meses[$clave]['ingresos'] += $row['monto'];
            } elseif ('gasto' === $row['tipo']) {
                $meses[$clave]['gastos'] += $row['monto'];
            }
        }

        $series = array_values($meses);
        $maxValor = 0.0;
        foreach ($series as $mes) {
            $maxValor = max($maxValor, $mes['ingresos'], $mes['gastos']);
        }
        if ($maxValor <= 0.0) {
            $maxValor = 1.0;
        }

        $paso = $this->axisStep($maxValor / 4);
        $ejeMaximo = ceil($maxValor / $paso) * $paso;
        $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
        $plotHeight = 240 - self::TOP - self::BOTTOM;
        $base = self::TOP + $plotHeight;

        $grid = [];
        for ($i = 0; $i <= 4; ++$i) {
            $grid[] = [
                'y' => round(self::TOP + ($i / 4) * $plotHeight, 1),
                'label' => $this->compact($ejeMaximo * (1 - $i / 4)),
            ];
        }

        $points = [];
        $incomePoints = [];
        $expensePoints = [];
        foreach ($series as $index => $mes) {
            $x = self::LEFT + $index * ($plotWidth / 11);
            $yIngreso = $base - ($mes['ingresos'] / $ejeMaximo) * $plotHeight;
            $yGasto = $base - ($mes['gastos'] / $ejeMaximo) * $plotHeight;
            $neto = $mes['ingresos'] - $mes['gastos'];

            $point = [
                'x' => round($x, 1),
                'yIngreso' => round($yIngreso, 1),
                'yGasto' => round($yGasto, 1),
                'label' => $mes['label'],
                'ingresos' => round($mes['ingresos'], 2),
                'gastos' => round($mes['gastos'], 2),
                'neto' => round($neto, 2),
            ];
            $points[] = $point;
            $incomePoints[] = [$point['x'], $point['yIngreso']];
            $expensePoints[] = [$point['x'], $point['yGasto']];
        }

        $incomePath = $this->smoothPath($incomePoints);
        $expensePath = $this->smoothPath($expensePoints);
        $totalIngresos = array_sum(array_column($series, 'ingresos'));
        $totalGastos = array_sum(array_column($series, 'gastos'));
        $mejorMes = $series[0];
        foreach ($series as $mes) {
            if ($mes['ingresos'] - $mes['gastos'] > $mejorMes['ingresos'] - $mejorMes['gastos']) {
                $mejorMes = $mes;
            }
        }

        return [
            'cashflow' => [
                'hasData' => $totalIngresos > 0.0 || $totalGastos > 0.0,
                'grid' => $grid,
                'points' => $points,
                'incomePath' => $incomePath,
                'expensePath' => $expensePath,
                'incomeArea' => $this->closeArea($incomePath, $incomePoints, $base),
                'expenseArea' => $this->closeArea($expensePath, $expensePoints, $base),
                'totalIngresos' => round($totalIngresos, 2),
                'totalGastos' => round($totalGastos, 2),
                'promedioNeto' => round(($totalIngresos - $totalGastos) / 12, 2),
                'ratioAhorro' => $totalIngresos > 0.0 ? round((($totalIngresos - $totalGastos) / $totalIngresos) * 100, 1) : 0.0,
                'mesesPositivos' => count(array_filter($series, static fn (array $mes): bool => $mes['ingresos'] - $mes['gastos'] > 0.0)),
                'mejorMes' => $mejorMes['label'],
            ],
            'donut' => $this->donut($summary['gastosPorCategoria'] ?? []),
        ];
    }

    /**
     * @param list<array{nombre: string, total: float}> $categorias
     *
     * @return array{hasData: bool, total: float, totalLabel: string, segments: list<array{label: string, total: float, porcentaje: int, color: string, dash: string, offset: string}>}
     */
    private function donut(array $categorias): array
    {
        $categorias = array_values(array_filter(
            $categorias,
            static fn (array $categoria): bool => $categoria['total'] > 0.0,
        ));
        usort($categorias, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $principales = array_slice($categorias, 0, 5);
        $resto = array_slice($categorias, 5);
        if ([] !== $resto) {
            $principales[] = [
                'nombre' => 'Otros',
                'total' => array_sum(array_column($resto, 'total')),
            ];
        }

        $total = array_sum(array_column($principales, 'total'));
        $segments = [];
        $offset = 0.0;

        foreach ($principales as $index => $categoria) {
            $longitud = $total > 0.0 ? ($categoria['total'] / $total) * self::CIRCUMFERENCE : 0.0;
            $segments[] = [
                'label' => $categoria['nombre'],
                'total' => round($categoria['total'], 2),
                'porcentaje' => $total > 0.0 ? (int) round(($categoria['total'] / $total) * 100) : 0,
                'color' => self::PALETA[$index % count(self::PALETA)],
                'dash' => sprintf('%s %s', round($longitud, 2), self::CIRCUMFERENCE),
                'offset' => (string) round(-$offset, 2),
            ];
            $offset += $longitud;
        }

        return [
            'hasData' => $total > 0.0,
            'total' => round($total, 2),
            'totalLabel' => $this->compact($total),
            'segments' => $segments,
        ];
    }

    /**
     * @param list<array{0: float, 1: float}> $points
     */
    private function smoothPath(array $points): string
    {
        if ([] === $points) {
            return '';
        }

        $path = sprintf('M %s %s', $points[0][0], $points[0][1]);
        $count = count($points);
        for ($i = 1; $i < $count; ++$i) {
            [$x0, $y0] = $points[$i - 1];
            [$x1, $y1] = $points[$i];
            $mitad = ($x1 - $x0) / 2;
            $path .= sprintf(' C %s %s %s %s %s %s', $x0 + $mitad, $y0, $x1 - $mitad, $y1, $x1, $y1);
        }

        return $path;
    }

    /**
     * @param list<array{0: float, 1: float}> $points
     */
    private function closeArea(string $path, array $points, float $base): string
    {
        if ([] === $points) {
            return '';
        }
        $primero = $points[0][0];
        $ultimo = $points[count($points) - 1][0];

        return sprintf('%s L %s %s L %s %s Z', $path, $ultimo, $base, $primero, $base);
    }

    private function axisStep(float $valor): float
    {
        if ($valor <= 0.0) {
            return 1.0;
        }

        $magnitud = 10 ** floor(log10($valor));
        $normalizado = $valor / $magnitud;
        $factor = match (true) {
            $normalizado <= 1.0 => 1.0,
            $normalizado <= 2.0 => 2.0,
            $normalizado <= 5.0 => 5.0,
            default => 10.0,
        };

        return $factor * $magnitud;
    }

    private function compact(float $valor): string
    {
        $signo = $valor < 0.0 ? '-' : '';
        $valor = abs($valor);

        if ($valor >= 1000000) {
            return $signo.'$ '.number_format($valor / 1000000, 1, ',', '.').'M';
        }
        if ($valor >= 1000) {
            return $signo.'$ '.number_format($valor / 1000, 1, ',', '.').'k';
        }

        return $signo.'$ '.number_format($valor, 0, ',', '.');
    }
}
