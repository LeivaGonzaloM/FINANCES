<?php

namespace App\Repository;

use App\Entity\Currency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Currency>
 */
class CurrencyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Currency::class);
    }

    /**
     * @return list<Currency>
     */
    public function findActiveOrdered(): array
    {
        /** @var list<Currency> $result */
        $result = $this->createQueryBuilder('c')
            ->where('c.activo = true')
            ->orderBy('c.nombre', 'ASC')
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
        foreach ($this->findActiveOrdered() as $currency) {
            $choices[$currency->getChoiceLabel()] = (string) $currency->getCodigo();
        }

        return $choices;
    }

    /**
     * @return list<string>
     */
    public function findActiveCodes(): array
    {
        return array_map(
            static fn (Currency $currency): string => (string) $currency->getCodigo(),
            $this->findActiveOrdered(),
        );
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.activo = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function existsActiveCode(string $code): bool
    {
        return null !== $this->createQueryBuilder('c')
            ->select('c.id')
            ->where('c.activo = true')
            ->andWhere('c.codigo = :code')
            ->setParameter('code', mb_strtoupper(trim($code)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
