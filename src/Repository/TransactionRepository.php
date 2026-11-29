<?php

namespace App\Repository;

use App\Dto\TransactionFilter;
use App\Entity\Category;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Transaction>
 */
class TransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Transaction::class);
    }

    /**
     * @return list<Transaction>
     */
    public function findForUser(User $user, TransactionFilter $filter): array
    {
        $qb = $this->createQueryBuilder('t')
            ->addSelect('a', 'c')
            ->leftJoin('t.account', 'a')
            ->leftJoin('t.category', 'c')
            ->where('t.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.fecha', 'DESC')
            ->addOrderBy('t.id', 'DESC');

        if (null !== $filter->account) {
            $qb->andWhere('a.id = :account')->setParameter('account', $filter->account);
        }

        if (null !== $filter->category) {
            $qb->andWhere('c.id = :category')->setParameter('category', $filter->category);
        }

        if (null !== $filter->tipo && '' !== $filter->tipo) {
            $qb->andWhere('t.tipo = :tipo')->setParameter('tipo', $filter->tipo);
        }

        if (null !== ($desde = $filter->getFechaDesde())) {
            $qb->andWhere('t.fecha >= :desde')->setParameter('desde', $desde);
        }

        if (null !== ($hasta = $filter->getFechaHastaExclusive())) {
            $qb->andWhere('t.fecha < :hasta')->setParameter('hasta', $hasta);
        }

        if (null !== $filter->q && '' !== $filter->q) {
            // Agrupar el OR es imprescindible: sin paréntesis, el AND del usuario
            // solo se aplica a la primera rama y se filtran movimientos ajenos.
            $qb->andWhere($qb->expr()->orX(
                'LOWER(t.descripcion) LIKE :q',
                'LOWER(a.nombre) LIKE :q',
                'LOWER(c.nombre) LIKE :q',
            ))->setParameter('q', '%'.mb_strtolower($filter->q).'%');
        }

        /** @var list<Transaction> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }

    /**
     * @return list<Transaction>
     */
    public function findLatestForUser(User $user, int $limit = 6): array
    {
        /** @var list<Transaction> $result */
        $result = $this->createQueryBuilder('t')
            ->addSelect('a', 'c')
            ->leftJoin('t.account', 'a')
            ->leftJoin('t.category', 'c')
            ->where('t.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.fecha', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $result;
    }

    /**
     * @return array{gasto: float, ingreso: float, transferencia: float}
     */
    public function getTotalsForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.tipo AS tipo', 'SUM(t.monto) AS total')
            ->where('t.user = :user')
            ->setParameter('user', $user)
            ->groupBy('t.tipo')
            ->getQuery()
            ->getArrayResult();

        return $this->hydrateTotals($rows);
    }

    /**
     * Totales en el rango [desde, hasta). Se usa para los resúmenes diario,
     * mensual y anual del home.
     *
     * @return array{gasto: float, ingreso: float, transferencia: float}
     */
    public function getTotalsForUserBetween(
        User $user,
        \DateTimeImmutable $desde,
        \DateTimeImmutable $hasta,
    ): array {
        $rows = $this->createQueryBuilder('t')
            ->select('t.tipo AS tipo', 'SUM(t.monto) AS total')
            ->where('t.user = :user')
            ->andWhere('t.fecha >= :desde')
            ->andWhere('t.fecha < :hasta')
            ->setParameter('user', $user)
            ->setParameter('desde', $desde)
            ->setParameter('hasta', $hasta)
            ->groupBy('t.tipo')
            ->getQuery()
            ->getArrayResult();

        return $this->hydrateTotals($rows);
    }

    /**
     * @param list<array{tipo: string, total: mixed}> $rows
     *
     * @return array{gasto: float, ingreso: float, transferencia: float}
     */
    private function hydrateTotals(array $rows): array
    {
        $totals = ['gasto' => 0.0, 'ingreso' => 0.0, 'transferencia' => 0.0];
        foreach ($rows as $row) {
            if (isset($totals[$row['tipo']])) {
                $totals[$row['tipo']] = (float) $row['total'];
            }
        }

        return $totals;
    }

    /**
     * @return array<int, array{gasto: float, ingreso: float}>
     */
    public function getTotalsByAccountForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('a.id AS accountId', 't.tipo AS tipo', 'SUM(t.monto) AS total')
            ->join('t.account', 'a')
            ->where('t.user = :user')
            ->setParameter('user', $user)
            ->groupBy('a.id', 't.tipo')
            ->getQuery()
            ->getArrayResult();

        $totals = [];
        foreach ($rows as $row) {
            $id = (int) $row['accountId'];
            $totals[$id] ??= ['gasto' => 0.0, 'ingreso' => 0.0];
            if (isset($totals[$id][$row['tipo']])) {
                $totals[$id][$row['tipo']] = (float) $row['total'];
            }
        }

        return $totals;
    }

    /**
     * Suma de gastos de un usuario en un rango [desde, hasta), opcionalmente
     * restringida a una categoría. Se usa para evaluar los límites de gasto.
     */
    public function sumExpensesForUserBetween(
        User $user,
        \DateTimeImmutable $desde,
        \DateTimeImmutable $hasta,
        ?Category $category = null,
    ): float {
        $qb = $this->createQueryBuilder('t')
            ->select('COALESCE(SUM(t.monto), 0)')
            ->where('t.user = :user')
            ->andWhere('t.tipo = :tipo')
            ->andWhere('t.fecha >= :desde')
            ->andWhere('t.fecha < :hasta')
            ->setParameter('user', $user)
            ->setParameter('tipo', 'gasto')
            ->setParameter('desde', $desde)
            ->setParameter('hasta', $hasta);

        if (null !== $category) {
            $qb->andWhere('t.category = :category')->setParameter('category', $category);
        }

        return (float) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<array{categoryId: int, nombre: string, total: float}>
     */
    public function getTotalsByCategoryForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('c.id AS categoryId', 'c.nombre AS nombre', 'SUM(t.monto) AS total')
            ->join('t.category', 'c')
            ->where('t.user = :user')
            ->andWhere('t.tipo = :tipo')
            ->setParameter('user', $user)
            ->setParameter('tipo', 'gasto')
            ->groupBy('c.id', 'c.nombre')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'categoryId' => (int) $row['categoryId'],
            'nombre' => (string) $row['nombre'],
            'total' => (float) $row['total'],
        ], $rows);
    }

    /**
     * Movimientos desde una fecha, usados para construir las series de los
     * gráficos del panel. Siempre se limitan al usuario autenticado.
     *
     * @return list<array{fecha: \DateTimeInterface, tipo: string, monto: float}>
     */
    public function getCashFlowRowsForUserSince(User $user, \DateTimeImmutable $desde): array
    {
        /** @var list<array{fecha: \DateTimeInterface, tipo: string, monto: float}> $rows */
        $rows = $this->createQueryBuilder('t')
            ->select('t.fecha', 't.tipo', 't.monto')
            ->where('t.user = :user')
            ->andWhere('t.fecha >= :desde')
            ->setParameter('user', $user)
            ->setParameter('desde', $desde)
            ->orderBy('t.fecha', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $rows;
    }
}
