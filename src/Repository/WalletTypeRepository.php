<?php

namespace App\Repository;

use App\Entity\WalletType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WalletType>
 */
class WalletTypeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WalletType::class);
    }

    /**
     * @return list<WalletType>
     */
    public function findActiveOrdered(): array
    {
        /** @var list<WalletType> $result */
        $result = $this->createQueryBuilder('w')
            ->where('w.activo = true')
            ->orderBy('w.nombre', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }

    /**
     * @return array<string, string> etiqueta => código
     */
    public function findActiveChoices(): array
    {
        $choices = [];
        foreach ($this->findActiveOrdered() as $walletType) {
            $choices[$walletType->getChoiceLabel()] = (string) $walletType->getCodigo();
        }

        return $choices;
    }

    /**
     * @return list<string>
     */
    public function findActiveCodes(): array
    {
        return array_map(
            static fn (WalletType $walletType): string => (string) $walletType->getCodigo(),
            $this->findActiveOrdered(),
        );
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->where('w.activo = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function existsActiveCode(string $code): bool
    {
        return null !== $this->createQueryBuilder('w')
            ->select('w.id')
            ->where('w.activo = true')
            ->andWhere('w.codigo = :code')
            ->setParameter('code', mb_strtolower(trim($code)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
