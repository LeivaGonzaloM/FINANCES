<?php

namespace App\Repository;

use App\Entity\Shortcut;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Shortcut>
 */
class ShortcutRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Shortcut::class);
    }

    /**
     * @return list<Shortcut>
     */
    public function findByUserOrdered(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->addSelect('a', 'c')
            ->leftJoin('s.account', 'a')
            ->leftJoin('s.category', 'c')
            ->where('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.nombre', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
