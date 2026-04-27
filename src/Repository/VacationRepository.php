<?php

namespace App\Repository;

use App\Entity\Vacation;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vacation>
 */
final class VacationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vacation::class);
    }

    /** @return list<Vacation> */
    public function findActiveOrderedByStartDate(): array
    {
        return $this->findBy(['isActive' => true], ['startDate' => 'ASC']);
    }

    public function createActiveWithRelationsQb(string $alias = 'v'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->select($alias)
            ->join(sprintf('%s.users', $alias), 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where(sprintf('%s.isActive = true', $alias))
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');
    }

    /** @return list<Vacation> */
    public function findActiveInRange(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $qb = $this->createActiveWithRelationsQb('v')
            ->andWhere('v.startDate <= :dateTo')
            ->andWhere('v.endDate >= :dateFrom')
            ->setParameter('dateFrom', $dateFrom->setTime(0, 0, 0))
            ->setParameter('dateTo', $dateTo->setTime(23, 59, 59));

        if (isset($filters['userId'])) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $filters['userId']);
        }

        if (isset($filters['professionId'])) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $filters['professionId']);
        }

        if (isset($filters['departmentId'])) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $filters['departmentId']);
        }

        return $qb->getQuery()->getResult();
    }
}

