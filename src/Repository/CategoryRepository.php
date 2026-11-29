<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * @return list<Category>
     */
    public function findByUserOrdered(User $user): array
    {
        /** @var list<Category> $result */
        $result = $this->createQueryBuilder('c')
            ->where('c.user = :user OR c.user IS NULL')
            ->setParameter('user', $user)
            ->orderBy('c.nombre', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
