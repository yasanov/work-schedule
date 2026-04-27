<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\DepartmentRepository;
use App\Repository\ProfessionRepository;
use App\Repository\ShiftTypeRepository;
use App\Repository\UserRepository;
use App\Repository\VacationRepository;

final class DirectoryReadService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly VacationRepository $vacationRepository,
        private readonly ShiftTypeRepository $shiftTypeRepository,
        private readonly DepartmentRepository $departmentRepository,
        private readonly ProfessionRepository $professionRepository,
        private readonly ApiInputService $apiInput,
        private readonly ApiViewService $apiView,
        private readonly BirthdayRangeMatcher $birthdayRangeMatcher,
    ) {
    }

    public function users(array $query): array
    {
        [$page, $perPage] = $this->apiInput->pagination($query);
        [$sort, $direction] = $this->apiInput->sort($query, ['fullName', 'birthday'], 'fullName');

        $qb = $this->userRepository->createQueryBuilder('u')
            ->select('u', 'p', 'd')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');

        if (isset($query['professionId']) && '' !== (string) $query['professionId']) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query['professionId']);
        }

        if (isset($query['departmentId']) && '' !== (string) $query['departmentId']) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query['departmentId']);
        }

        $search = trim((string) ($query['search'] ?? ''));
        if ('' !== $search) {
            $qb->andWhere('LOWER(u.fullName) LIKE :search OR LOWER(u.email) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }

        $users = array_values(array_filter(
            $qb->getQuery()->getResult(),
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));

        usort($users, function (User $left, User $right) use ($sort, $direction): int {
            $leftValue = 'birthday' === $sort ? $left->getBirthday()?->format('Y-m-d') ?? '' : $left->getFullName();
            $rightValue = 'birthday' === $sort ? $right->getBirthday()?->format('Y-m-d') ?? '' : $right->getFullName();

            return 'desc' === $direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        return $this->apiInput->paginate(array_map($this->apiView->publicUser(...), $users), $page, $perPage);
    }

    public function birthdays(array $query): array
    {
        [$page, $perPage] = $this->apiInput->pagination($query);
        [$sort, $direction] = $this->apiInput->sort($query, ['birthday', 'fullName'], 'birthday');

        $qb = $this->userRepository->createQueryBuilder('u')
            ->select('u', 'p', 'd')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true')
            ->andWhere('u.birthday IS NOT NULL');

        if (isset($query['userId']) && '' !== (string) $query['userId']) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $query['userId']);
        }

        if (isset($query['professionId']) && '' !== (string) $query['professionId']) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query['professionId']);
        }

        if (isset($query['departmentId']) && '' !== (string) $query['departmentId']) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query['departmentId']);
        }

        $dateFrom = $this->apiInput->optionalDate($query['dateFrom'] ?? null, 'dateFrom');
        $dateTo = $this->apiInput->optionalDate($query['dateTo'] ?? null, 'dateTo');

        $users = array_values(array_filter(
            $qb->getQuery()->getResult(),
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));

        if ($dateFrom || $dateTo) {
            $users = array_values(array_filter($users, function (User $user) use ($dateFrom, $dateTo): bool {
                $birthday = $user->getBirthday();

                return null !== $birthday && $this->birthdayRangeMatcher->isInRange($birthday, $dateFrom, $dateTo);
            }));
        }

        usort($users, function (User $left, User $right) use ($sort, $direction): int {
            $leftValue = 'fullName' === $sort ? $left->getFullName() : $left->getBirthday()?->format('Y-m-d') ?? '';
            $rightValue = 'fullName' === $sort ? $right->getFullName() : $right->getBirthday()?->format('Y-m-d') ?? '';

            return 'desc' === $direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        $items = array_map(static fn (array $user): array => [
            'user' => $user,
            'birthday' => $user['birthday'],
        ], array_map($this->apiView->publicUser(...), $users));

        return $this->apiInput->paginate($items, $page, $perPage);
    }

    public function vacations(array $query): array
    {
        [$page, $perPage] = $this->apiInput->pagination($query);
        [$sort, $direction] = $this->apiInput->sort($query, ['startDate', 'endDate'], 'startDate');

        $qb = $this->vacationRepository->createQueryBuilder('v')
            ->select('v')
            ->join('v.users', 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('v.isActive = true')
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');

        if (isset($query['userId']) && '' !== (string) $query['userId']) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $query['userId']);
        }

        if (isset($query['professionId']) && '' !== (string) $query['professionId']) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query['professionId']);
        }

        if (isset($query['departmentId']) && '' !== (string) $query['departmentId']) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query['departmentId']);
        }

        $dateFrom = $this->apiInput->optionalDate($query['dateFrom'] ?? null, 'dateFrom');
        $dateTo = $this->apiInput->optionalDate($query['dateTo'] ?? null, 'dateTo');

        if ($dateFrom) {
            $qb->andWhere('v.endDate >= :dateFrom')->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo) {
            $qb->andWhere('v.startDate <= :dateTo')->setParameter('dateTo', $dateTo);
        }

        $items = array_map($this->apiView->vacation(...), $qb->getQuery()->getResult());
        usort($items, static function (array $left, array $right) use ($sort, $direction): int {
            $comparison = strcmp($left[$sort], $right[$sort]);

            return 'desc' === $direction ? -$comparison : $comparison;
        });

        return $this->apiInput->paginate($items, $page, $perPage);
    }

    public function shiftTypes(): array
    {
        return array_map(
            $this->apiView->shiftType(...),
            $this->shiftTypeRepository->findBy(['isActive' => true], ['name' => 'ASC']),
        );
    }

    public function departments(): array
    {
        return array_map(
            $this->apiView->department(...),
            $this->departmentRepository->findBy(['isActive' => true], ['name' => 'ASC']),
        );
    }

    public function professions(): array
    {
        return array_map(
            $this->apiView->profession(...),
            $this->professionRepository->findBy(['isActive' => true], ['name' => 'ASC']),
        );
    }
}
