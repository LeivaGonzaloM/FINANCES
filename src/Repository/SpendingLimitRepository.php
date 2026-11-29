<?php

namespace App\Repository;

use App\Entity\SpendingLimit;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SpendingLimit>
 */
class SpendingLimitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SpendingLimit::class);
    }

    /**
     * @return list<SpendingLimit>
     */
    public function findByUserOrdered(User $user): array
    {
        /** @var list<SpendingLimit> $result */
        $result = $this->createQueryBuilder('l')
            ->addSelect('c')
            ->leftJoin('l.category', 'c')
            ->where('l.user = :user')
            ->setParameter('user', $user)
            ->orderBy('l.activo', 'DESC')
            ->addOrderBy('l.nombre', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
