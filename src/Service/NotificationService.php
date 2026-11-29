<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crea avisos internos. Permite agrupar varios en un solo flush con create() +
 * flush(), o bien usar notify() para un aviso puntual.
 */
final readonly class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $users,
    ) {
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function create(
        User $user,
        string $tipo,
        string $titulo,
        string $mensaje,
        array $datos = [],
    ): Notification {
        $notification = (new Notification())
            ->setUser($user)
            ->setTipo($tipo)
            ->setTitulo($titulo)
            ->setMensaje($mensaje)
            ->setDatos([] === $datos ? null : $datos);

        $this->em->persist($notification);

        return $notification;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function notify(
        User $user,
        string $tipo,
        string $titulo,
        string $mensaje,
        array $datos = [],
    ): Notification {
        $notification = $this->create($user, $tipo, $titulo, $mensaje, $datos);
        $this->flush();

        return $notification;
    }

    public function flush(): void
    {
        $this->em->flush();
    }

    /**
     * @return list<User>
     */
    public function admins(): array
    {
        return $this->users->findAdmins();
    }
}
