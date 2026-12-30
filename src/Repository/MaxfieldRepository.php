<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Maxfield;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Maxfield>
 */
class MaxfieldRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Maxfield::class);
    }

    /**
     * @return Maxfield[]
     */
    public function search(?string $search = null): array
    {
        return $this->createQueryBuilderSearch($search)
            ->getQuery()
            ->getResult();
    }

    public function createQueryBuilderSearch(
        ?string $search = null
    ): QueryBuilder {
        $queryBuilder = $this->createQueryBuilder('m')
            ->orderBy('m.name', SortDirection::Ascending);

        if (null !== $search && '' !== $search) {
            $queryBuilder->andWhere('LOWER(m.name) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return $queryBuilder;
    }
}
