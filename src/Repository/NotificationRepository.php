<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * @return list<Notification>
     */
    public function findForUserOrdered(User $user, int $limit = 50, string $filtro = 'todas'): array
    {
        $qb = $this->createQueryBuilder('n')
            ->where('n.user = :user')
            ->setParameter('user', $user);

        if ('sin_leer' === $filtro) {
            $qb->andWhere('n.leido = false');
        } elseif (\in_array($filtro, [
            Notification::TYPE_CONTACT,
            Notification::TYPE_LIMIT,
            Notification::TYPE_GOAL,
            Notification::TYPE_REMINDER,
        ], true)) {
            $qb->andWhere('n.tipo = :tipo')->setParameter('tipo', $filtro);
        }

        /** @var list<Notification> $result */
        $result = $qb
            ->orderBy('n.leido', 'ASC')
            ->addOrderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $result;
    }

    public function countForUser(User $user, ?string $tipo = null): int
    {
        $qb = $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.user = :user')
            ->setParameter('user', $user);

        if (null !== $tipo) {
            $qb->andWhere('n.tipo = :tipo')->setParameter('tipo', $tipo);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<Notification>
     */
    public function findLatestForUser(User $user, int $limit = 5): array
    {
        /** @var list<Notification> $result */
        $result = $this->createQueryBuilder('n')
            ->where('n.user = :user')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $result;
    }


    public function countUnread(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.user = :user')
            ->andWhere('n.leido = false')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function markAllAsRead(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->update(Notification::class, 'n')
            ->set('n.leido', ':leido')
            ->where('n.user = :user')
            ->setParameter('leido', true)
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}
