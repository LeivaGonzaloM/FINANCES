<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Shortcut;
use App\Entity\Transaction;
use App\Entity\User;
use App\Repository\ShortcutRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Convierte los atajos en gastos e ingresos recurrentes.
 *
 * Por cada suscripción activa avisa una sola vez por mes cuando entra en la
 * ventana de anticipación y, si el usuario lo pidió, crea el movimiento
 * cuando llega el vencimiento. Los marcadores por período hacen que ejecutar
 * sync() varias veces el mismo día no duplique avisos ni movimientos.
 */
final readonly class RecurringShortcutService
{
    public function __construct(
        private ShortcutRepository $shortcuts,
        private NotificationService $notifications,
        private EntityManagerInterface $em,
    ) {
    }

    public function sync(User $user, ?\DateTimeImmutable $hoy = null): void
    {
        $hoy = ($hoy ?? new \DateTimeImmutable('today'))->setTime(0, 0, 0);
        $periodo = $hoy->format('Y-m');
        $cambio = false;

        foreach ($this->shortcuts->findByUserOrdered($user) as $shortcut) {
            if (!$shortcut->isActivo()) {
                continue;
            }

            $vencimiento = $shortcut->vencimientoPara($hoy);
            $avisoDesde = $vencimiento->modify(\sprintf('-%d days', $shortcut->getAvisoDias()));

            if ($hoy >= $avisoDesde && $shortcut->getUltimoAvisoPeriodo() !== $periodo) {
                $this->notifications->create(
                    $user,
                    Notification::TYPE_REMINDER,
                    $this->tituloAviso($shortcut, $vencimiento, $hoy),
                    $this->mensajeAviso($shortcut, $vencimiento, $hoy),
                    [
                        'shortcutId' => $shortcut->getId(),
                        'periodo' => $periodo,
                        'vencimiento' => $vencimiento->format('Y-m-d'),
                        'monto' => (float) $shortcut->getMonto(),
                        'autoRegistrar' => $shortcut->isAutoRegistrar(),
                    ],
                );
                $shortcut->setUltimoAvisoPeriodo($periodo);
                $cambio = true;
            }

            if ($shortcut->isAutoRegistrar()
                && $hoy >= $vencimiento
                && $shortcut->getUltimoRegistroPeriodo() !== $periodo
            ) {
                $this->registrar($shortcut, $vencimiento);
                $shortcut->setUltimoRegistroPeriodo($periodo);
                $cambio = true;
            }
        }

        if ($cambio) {
            $this->em->flush();
        }
    }

    private function registrar(Shortcut $shortcut, \DateTimeImmutable $vencimiento): void
    {
        $detalle = $shortcut->getDescripcion() ? ' · '.$shortcut->getDescripcion() : '';

        $movimiento = (new Transaction())
            ->setUser($shortcut->getUser())
            ->setAccount($shortcut->getAccount())
            ->setCategory($shortcut->getCategory())
            ->setTipo((string) $shortcut->getTipo())
            ->setMonto((string) $shortcut->getMonto())
            ->setDescripcion(\sprintf('%s (%s)%s', $shortcut->getNombre(), $vencimiento->format('m/Y'), $detalle))
            ->setFecha(new \DateTime($vencimiento->format('Y-m-d')))
            ->setSincronizado(true);

        $this->em->persist($movimiento);
    }

    private function tituloAviso(
        Shortcut $shortcut,
        \DateTimeImmutable $vencimiento,
        \DateTimeImmutable $hoy,
    ): string {
        $cuando = match (true) {
            $vencimiento > $hoy => 'Próximo débito',
            $vencimiento == $hoy => 'Vence hoy',
            default => 'Débito pendiente',
        };

        if ('ingreso' === $shortcut->getTipo()) {
            $cuando = match (true) {
                $vencimiento > $hoy => 'Próximo cobro',
                $vencimiento == $hoy => 'Se cobra hoy',
                default => 'Cobro pendiente',
            };
        }

        return \sprintf('%s: %s', $cuando, $shortcut->getNombre());
    }

    private function mensajeAviso(
        Shortcut $shortcut,
        \DateTimeImmutable $vencimiento,
        \DateTimeImmutable $hoy,
    ): string {
        $verbo = 'gasto' === $shortcut->getTipo() ? 'se debitarán' : 'se acreditarán';
        $monto = number_format((float) $shortcut->getMonto(), 2, ',', '.');
        $cuenta = $shortcut->getAccount()?->getNombre() ?? 'tu cuenta';

        $momento = match (true) {
            $vencimiento > $hoy => \sprintf('El %s', $vencimiento->format('d/m')),
            $vencimiento == $hoy => 'Hoy',
            default => \sprintf('El %s (venció)', $vencimiento->format('d/m')),
        };

        $mensaje = \sprintf(
            '%s %s $ %s de %s. Aviso programado con %d día(s) de anticipación.',
            $momento,
            $verbo,
            $monto,
            $cuenta,
            $shortcut->getAvisoDias(),
        );

        if ($shortcut->isAutoRegistrar()) {
            if ($hoy >= $vencimiento) {
                $mensaje .= ' El movimiento ya fue registrado automáticamente.';
            } else {
                $mensaje .= ' Se registrará automáticamente ese día.';
            }
        } else {
            $mensaje .= ' Registralo desde la opción «Registrar ahora» cuando quieras.';
        }

        return $mensaje;
    }
}
