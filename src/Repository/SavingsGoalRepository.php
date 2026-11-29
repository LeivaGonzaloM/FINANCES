<?php

namespace App\Repository;

use App\Entity\SavingsGoal;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SavingsGoal>
 */
class SavingsGoalRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SavingsGoal::class);
    }

    /**
     * @return list<SavingsGoal>
     */
    public function findByUserOrdered(User $user): array
    {
        /** @var list<SavingsGoal> $result */
        $result = $this->createQueryBuilder('g')
            ->addSelect('a')
            ->leftJoin('g.account', 'a')
            ->where('g.user = :user')
            ->setParameter('user', $user)
            ->orderBy('g.completada', 'ASC')
            ->addOrderBy('g.nombre', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
