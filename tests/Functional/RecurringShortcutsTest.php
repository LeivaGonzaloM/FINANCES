<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Notification;
use App\Entity\Shortcut;
use App\Entity\Transaction;
use App\Entity\User;
use App\Service\RecurringShortcutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RecurringShortcutsTest extends DatabaseWebTestCase
{
    public function testNotifyOnlySubscriptionWarnsOncePerPeriodAndNeverCreatesTransactions(): void
    {
        $user = $this->createUser('recurrentes-aviso@example.com');
        $account = $this->createAccount($user, 'Cuenta principal');
        $shortcut = $this->createShortcut($user, $account, null, 'Netflix', 'gasto', '1200.00', 5, 3, false, true);
        $service = static::getContainer()->get(RecurringShortcutService::class);

        $service->sync($user, new \DateTimeImmutable('2026-12-01'));
        $avisos = $this->avisos($user);
        self::assertCount(0, $avisos, 'Con 4 días de anticipación todavía no debe avisar.');

        $service->sync($user, new \DateTimeImmutable('2026-12-02'));
        $avisos = $this->avisos($user);
        self::assertCount(1, $avisos);
        $aviso = $avisos[0];
        self::assertSame('Próximo débito: Netflix', $aviso->getTitulo());
        self::assertStringContainsString('05/12', $aviso->getMensaje());
        self::assertStringContainsString('1.200,00', $aviso->getMensaje());
        self::assertSame($shortcut->getId(), $aviso->getDatos()['shortcutId'] ?? null);
        self::assertSame('2026-12', $aviso->getDatos()['periodo'] ?? null);

        $service->sync($user, new \DateTimeImmutable('2026-12-05'));
        $service->sync($user, new \DateTimeImmutable('2026-12-20'));
        self::assertCount(1, $this->avisos($user), 'El mismo mes no debe generar avisos duplicados.');
        self::assertCount(0, $this->movimientos($user), 'Una suscripción sin registro automático nunca crea movimientos.');

        $service->sync($user, new \DateTimeImmutable('2027-01-02'));
        self::assertCount(2, $this->avisos($user), 'El mes siguiente habilita un aviso nuevo.');
    }

    public function testAutoSubscriptionRegistersItsTransactionOnlyOnce(): void
    {
        $user = $this->createUser('recurrentes-auto@example.com');
        $account = $this->createAccount($user, 'Billetera');
        $category = $this->createCategory($user, 'Entretenimiento');
        $this->createShortcut($user, $account, $category, 'Spotify', 'gasto', '900.00', 5, 3, true, true);
        $service = static::getContainer()->get(RecurringShortcutService::class);

        $service->sync($user, new \DateTimeImmutable('2026-12-02'));
        self::assertCount(0, $this->movimientos($user), 'Antes del vencimiento solo avisa.');
        self::assertCount(1, $this->avisos($user));

        $service->sync($user, new \DateTimeImmutable('2026-12-05'));
        $movimientos = $this->movimientos($user);
        self::assertCount(1, $movimientos);
        $movimiento = $movimientos[0];
        self::assertSame($user->getId(), $movimiento->getUser()?->getId());
        self::assertSame('gasto', $movimiento->getTipo());
        self::assertSame('900.00', $movimiento->getMonto());
        self::assertSame('2026-12-05', $movimiento->getFecha()->format('Y-m-d'));
        self::assertStringStartsWith('Spotify (12/2026)', $movimiento->getDescripcion());
        self::assertStringContainsString('Prueba recurrente', $movimiento->getDescripcion());
        self::assertTrue($movimiento->isSincronizado());
        self::assertSame($category->getId(), $movimiento->getCategory()?->getId());

        $service->sync($user, new \DateTimeImmutable('2026-12-18'));
        self::assertCount(1, $this->movimientos($user), 'No debe duplicar el movimiento del mismo mes.');
        self::assertCount(1, $this->avisos($user));
    }

    public function testIncomeIsRegisteredAutomaticallyAndDay31IsClamped(): void
    {
        $user = $this->createUser('recurrentes-fines@example.com');
        $account = $this->createAccount($user, 'Cuenta principal');
        $this->createShortcut($user, $account, null, 'Cobro fijo', 'ingreso', '500.00', 31, 1, true, true);
        $service = static::getContainer()->get(RecurringShortcutService::class);

        $service->sync($user, new \DateTimeImmutable('2026-02-28'));

        $movimientos = $this->movimientos($user);
        self::assertCount(1, $movimientos);
        self::assertSame('ingreso', $movimientos[0]->getTipo());
        self::assertSame('2026-02-28', $movimientos[0]->getFecha()->format('Y-m-d'), 'En febrero el día 31 se ajusta al último día.');
        self::assertCount(1, $this->avisos($user));
        self::assertStringContainsString('Se cobra hoy', $this->avisos($user)[0]->getTitulo());
    }

    public function testPausedSubscriptionIsIgnored(): void
    {
        $user = $this->createUser('recurrentes-pausa@example.com');
        $account = $this->createAccount($user, 'Cuenta principal');
        $this->createShortcut($user, $account, null, 'Alquiler pausado', 'gasto', '500.00', 5, 3, true, false);
        $service = static::getContainer()->get(RecurringShortcutService::class);

        $service->sync($user, new \DateTimeImmutable('2026-12-06'));

        self::assertCount(0, $this->avisos($user));
        self::assertCount(0, $this->movimientos($user));
    }

    /**
     * @return list<Notification>
     */
    private function avisos(User $user): array
    {
        return static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Notification::class)
            ->findBy(['user' => $user, 'tipo' => Notification::TYPE_REMINDER]);
    }

    /**
     * @return list<Transaction>
     */
    private function movimientos(User $user): array
    {
        return static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Transaction::class)
            ->findBy(['user' => $user]);
    }

    private function createUser(string $email): User
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($email);
        $user->setRoles(['ROLE_USER']);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));

        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function createAccount(User $user, string $nombre): Account
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $account = new Account();
        $account->setNombre($nombre);
        $account->setTipo('efectivo');
        $account->setMoneda('ARS');
        $account->setSaldoInicial('0.00');
        $account->setUser($user);

        $em->persist($account);
        $em->flush();

        return $account;
    }

    private function createCategory(User $user, string $nombre): Category
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $category = new Category();
        $category->setNombre($nombre);
        $category->setTipo('gasto');
        $category->setColorHex('#d4af37');
        $category->setIcono('bi bi-cart3');
        $category->setUser($user);

        $em->persist($category);
        $em->flush();

        return $category;
    }

    private function createShortcut(
        User $user,
        Account $account,
        ?Category $category,
        string $nombre,
        string $tipo,
        string $monto,
        int $dia,
        int $avisoDias,
        bool $autoRegistrar,
        bool $activo,
    ): Shortcut {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $shortcut = new Shortcut();
        $shortcut->setUser($user);
        $shortcut->setAccount($account);
        $shortcut->setCategory($category);
        $shortcut->setNombre($nombre);
        $shortcut->setIcono('bi bi-calendar-check');
        $shortcut->setTipo($tipo);
        $shortcut->setMonto($monto);
        $shortcut->setDescripcion('Prueba recurrente');
        $shortcut->setDia($dia);
        $shortcut->setAvisoDias($avisoDias);
        $shortcut->setAutoRegistrar($autoRegistrar);
        $shortcut->setActivo($activo);

        $em->persist($shortcut);
        $em->flush();

        return $shortcut;
    }
}
