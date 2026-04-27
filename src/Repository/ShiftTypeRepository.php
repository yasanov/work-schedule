<?php

namespace App\Repository;

use App\Entity\ShiftType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShiftType>
 */
final class ShiftTypeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShiftType::class);
    }

    /** @return list<ShiftType> */
    public function findActiveOrderedByName(): array
    {
        return $this->findBy(['isActive' => true], ['name' => 'ASC']);
    }
}

