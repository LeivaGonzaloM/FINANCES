<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\SavingsGoal;
use App\Entity\SpendingLimit;
use App\Entity\User;
use App\Repository\SavingsGoalRepository;
use App\Repository\SpendingLimitRepository;
use App\Repository\TransactionRepository;

/**
 * Evalúa límites de gasto y objetivos de ahorro, y genera avisos una sola vez
 * por período o por objetivo alcanzado.
 */
final readonly class FinanceAlertService
{
    public function __construct(
        private TransactionRepository $transactions,
        private SpendingLimitRepository $limits,
        private SavingsGoalRepository $goals,
        private NotificationService $notifications,
    ) {
    }

    public function sync(User $user): void
    {
        $cambio = false;

        foreach ($this->limits->findByUserOrdered($user) as $limit) {
            if (!$limit->isActivo()) {
                continue;
            }

            [$desde, $hasta, $clave] = $this->period($limit->getPeriodo());
            $gastado = $this->transactions->sumExpensesForUserBetween(
                $user,
                $desde,
                $hasta,
                $limit->getCategory(),
            );
            $tope = (float) $limit->getMontoLimite();

            if ($gastado >= $tope && $limit->getAlertaPeriodo() !== $clave) {
                $limit->setAlertaPeriodo($clave);
                $this->notifications->create(
                    $user,
                    Notification::TYPE_LIMIT,
                    'Límite de gasto superado',
                    \sprintf(
                        'Tu límite «%s» (%s) se superó: gastaste $ %s de un máximo de $ %s.',
                        $limit->getNombre(),
                        $limit->getPeriodoLabel(),
                        number_format($gastado, 2, ',', '.'),
                        number_format($tope, 2, ',', '.'),
                    ),
                    [
                        'limiteId' => $limit->getId(),
                        'periodo' => $clave,
                        'gastado' => $gastado,
                        'tope' => $tope,
                    ],
                );
                $cambio = true;
            } elseif ($gastado < $tope && null !== $limit->getAlertaPeriodo()) {
                // Si vuelve a bajar, se habilita un nuevo aviso para el mismo período.
                $limit->setAlertaPeriodo(null);
                $cambio = true;
            }
        }

        foreach ($this->goals->findByUserOrdered($user) as $goal) {
            $this->syncGoal($user, $goal);
            $cambio = true;
        }

        if ($cambio) {
            $this->notifications->flush();
        }
    }

    public function syncGoal(User $user, SavingsGoal $goal): void
    {
        $alcanzado = (float) $goal->getMontoActual() >= (float) $goal->getMontoObjetivo();

        if ($alcanzado && !$goal->isCompletada()) {
            $goal->setCompletada(true);
            $this->notifications->create(
                $user,
                Notification::TYPE_GOAL,
                '¡Objetivo alcanzado!',
                \sprintf('Llegaste al objetivo «%s». Ahorraste $ %s.', $goal->getNombre(), number_format((float) $goal->getMontoActual(), 2, ',', '.')),
                ['objetivoId' => $goal->getId()],
            );
        } elseif (!$alcanzado && $goal->isCompletada()) {
            $goal->setCompletada(false);
        }
    }

    /**
     * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable, 2: string}
     */
    private function period(string $periodo): array
    {
        $hoy = new \DateTimeImmutable('today');

        return match ($periodo) {
            SpendingLimit::PERIOD_DAY => [
                $hoy,
                $hoy->modify('+1 day'),
                $hoy->format('Y-m-d'),
            ],
            SpendingLimit::PERIOD_YEAR => [
                $hoy->modify('first day of January this year'),
                $hoy->modify('first day of January next year'),
                $hoy->format('Y'),
            ],
            default => [
                $hoy->modify('first day of this month'),
                $hoy->modify('first day of next month'),
                $hoy->format('Y-m'),
            ],
        };
    }
}
