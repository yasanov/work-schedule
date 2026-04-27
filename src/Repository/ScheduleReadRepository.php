<?php

namespace App\Repository;

use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

final class ScheduleReadRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** @return list<Shift> */
    public function findActiveSingleShifts(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(Shift::class, 's')
            ->join('s.shiftType', 'st')
            ->join('s.users', 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('s.isActive = true')
            ->andWhere('st.isActive = true')
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true')
            ->andWhere('s.startAt <= :dateTo')
            ->andWhere('s.endAt >= :dateFrom')
            ->setParameter('dateFrom', $dateFrom)
            ->setParameter('dateTo', $dateTo);

        $this->applyUserFilters($qb, $filters, 'u', 'st');

        return $qb->getQuery()->getResult();
    }

    /** @return list<RecurringShift> */
    public function findActiveRecurringShifts(array $filters): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('rs')
            ->from(RecurringShift::class, 'rs')
            ->join('rs.shiftType', 'st')
            ->join('rs.users', 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('rs.isActive = true')
            ->andWhere('st.isActive = true')
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');

        $this->applyUserFilters($qb, $filters, 'u', 'st');

        return $qb->getQuery()->getResult();
    }

    /** @return list<User> */
    public function findActiveBirthdayUsers(array $filters): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true')
            ->andWhere('u.birthday IS NOT NULL');

        $this->applyUserFilters($qb, $filters, 'u', '');

        return $qb->getQuery()->getResult();
    }

    private function applyUserFilters(QueryBuilder $qb, array $filters, string $userAlias, string $shiftTypeAlias): void
    {
        if (isset($filters['userId'])) {
            $qb->andWhere(sprintf('%s.id = :userId', $userAlias))->setParameter('userId', $filters['userId']);
        }

        if (isset($filters['professionId'])) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $filters['professionId']);
        }

        if (isset($filters['departmentId'])) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $filters['departmentId']);
        }

        if ('' !== $shiftTypeAlias && isset($filters['shiftTypeId'])) {
            $qb->andWhere(sprintf('%s.id = :shiftTypeId', $shiftTypeAlias))->setParameter('shiftTypeId', $filters['shiftTypeId']);
        }
    }
}

