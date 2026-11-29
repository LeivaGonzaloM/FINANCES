<?php

namespace App\Service;

use App\Entity\Category;
use App\Entity\SpendingLimit;
use App\Entity\User;
use App\Repository\AccountRepository;
use App\Repository\NotificationRepository;
use App\Repository\SavingsGoalRepository;
use App\Repository\ShortcutRepository;
use App\Repository\SpendingLimitRepository;
use App\Repository\TransactionRepository;

/**
 * Consolida los datos que se muestran en el panel principal y en el listado
 * de cuentas. Toda la información se calcula para el usuario autenticado.
 */
final readonly class FinanceSummaryService
{
    public const PERIOD_DAY = 'dia';
    public const PERIOD_MONTH = 'mes';
    public const PERIOD_YEAR = 'anio';
    public const PERIOD_ALL = 'todo';

    public function __construct(
        private TransactionRepository $transactions,
        private AccountRepository $accounts,
        private ShortcutRepository $shortcuts,
        private SpendingLimitRepository $limits,
        private SavingsGoalRepository $goals,
        private NotificationRepository $notifications,
    ) {
    }

    /**
     * @return array{
     *     balance: float,
     *     ingresos: float,
     *     gastos: float,
     *     periodo: string,
     *     periodoLabel: string,
     *     historicoBalance: float,
     *     cuentas: list<array{entity: \App\Entity\Account, saldoActual: float, movimientos: int}>,
     *     ultimosMovimientos: list<\App\Entity\Transaction>,
     *     atajos: list<\App\Entity\Shortcut>,
     *     gastosPorCategoria: list<array{categoryId: int, nombre: string, total: float}>,
     *     limites: list<array{entity: \App\Entity\SpendingLimit, gastado: float, porcentaje: float}>,
     *     objetivos: list<\App\Entity\SavingsGoal>,
     *     notificacionesSinLeer: int
     * }
     */
    public function forUser(User $user, string $periodo = self::PERIOD_ALL): array
    {
        $historico = $this->transactions->getTotalsForUser($user);
        [$desde, $hasta] = $this->periodRange($periodo);
        $totals = null === $desde
            ? $historico
            : $this->transactions->getTotalsForUserBetween($user, $desde, $hasta);

        $byAccount = $this->transactions->getTotalsByAccountForUser($user);
        $accounts = [];

        foreach ($this->accounts->findByUserOrdered($user) as $account) {
            $id = (int) $account->getId();
            $income = $byAccount[$id]['ingreso'] ?? 0.0;
            $expense = $byAccount[$id]['gasto'] ?? 0.0;

            $accounts[] = [
                'entity' => $account,
                'saldoActual' => (float) $account->getSaldoInicial() + $income - $expense,
                'movimientos' => $account->getTransactions()->count(),
            ];
        }

        $limites = [];
        foreach ($this->limits->findByUserOrdered($user) as $limit) {
            $gastado = $this->gastadoEnPeriodo($user, $limit->getPeriodo(), $limit->getCategory());
            $tope = (float) $limit->getMontoLimite();
            $limites[] = [
                'entity' => $limit,
                'gastado' => $gastado,
                'porcentaje' => $tope > 0.0 ? round(($gastado / $tope) * 100, 1) : 0.0,
            ];
        }

        return [
            'balance' => $totals['ingreso'] - $totals['gasto'],
            'ingresos' => $totals['ingreso'],
            'gastos' => $totals['gasto'],
            'periodo' => $periodo,
            'periodoLabel' => match ($periodo) {
                self::PERIOD_DAY => 'de hoy',
                self::PERIOD_MONTH => 'de este mes',
                self::PERIOD_YEAR => 'de este año',
                default => 'acumulado',
            },
            'historicoBalance' => $historico['ingreso'] - $historico['gasto'],
            'cuentas' => $accounts,
            'ultimosMovimientos' => $this->transactions->findLatestForUser($user),
            'atajos' => $this->shortcuts->findByUserOrdered($user),
            'gastosPorCategoria' => $this->transactions->getTotalsByCategoryForUser($user),
            'limites' => $limites,
            'objetivos' => $this->goals->findByUserOrdered($user),
            'notificacionesSinLeer' => $this->notifications->countUnread($user),
        ];
    }

    /**
     * @return array{0: ?\DateTimeImmutable, 1: ?\DateTimeImmutable}
     */
    private function periodRange(string $periodo): array
    {
        $hoy = new \DateTimeImmutable('today');

        return match ($periodo) {
            self::PERIOD_DAY => [$hoy, $hoy->modify('+1 day')],
            self::PERIOD_MONTH => [
                $hoy->modify('first day of this month'),
                $hoy->modify('first day of next month'),
            ],
            self::PERIOD_YEAR => [
                $hoy->modify('first day of January this year'),
                $hoy->modify('first day of January next year'),
            ],
            default => [null, null],
        };
    }

    private function gastadoEnPeriodo(User $user, string $periodo, ?Category $category): float
    {
        $hoy = new \DateTimeImmutable('today');
        [$desde, $hasta] = match ($periodo) {
            SpendingLimit::PERIOD_DAY => [$hoy, $hoy->modify('+1 day')],
            SpendingLimit::PERIOD_YEAR => [
                $hoy->modify('first day of January this year'),
                $hoy->modify('first day of January next year'),
            ],
            default => [$hoy->modify('first day of this month'), $hoy->modify('first day of next month')],
        };

        return $this->transactions->sumExpensesForUserBetween($user, $desde, $hasta, $category);
    }
}
