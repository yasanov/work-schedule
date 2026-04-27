<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByNormalizedEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower($email)]);
    }

    /** @return list<User> */
    public function findActiveOrderedByFullName(): array
    {
        return $this->findBy(['isActive' => true], ['fullName' => 'ASC']);
    }

    public function createActiveWithRelationsQb(string $alias = 'u'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->select($alias, 'p', 'd')
            ->join(sprintf('%s.profession', $alias), 'p')
            ->join(sprintf('%s.department', $alias), 'd')
            ->where(sprintf('%s.isActive = true', $alias))
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');
    }
}

