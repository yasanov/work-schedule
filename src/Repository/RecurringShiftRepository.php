<?php

namespace App\Repository;

use App\Entity\RecurringShift;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecurringShift>
 */
final class RecurringShiftRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecurringShift::class);
    }

    /** @return list<RecurringShift> */
    public function findActiveOrderedByCreatedAt(): array
    {
        return $this->findBy(['isActive' => true], ['createdAt' => 'ASC']);
    }
}

