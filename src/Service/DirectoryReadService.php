<?php

namespace App\Service;

use App\Dto\DirectoryBirthdaysQueryDto;
use App\Dto\DirectoryUsersQueryDto;
use App\Dto\DirectoryVacationsQueryDto;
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

    public function users(DirectoryUsersQueryDto $query): array
    {
        $qb = $this->userRepository->createActiveWithRelationsQb('u');

        if (null !== $query->professionId) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query->professionId);
        }

        if (null !== $query->departmentId) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query->departmentId);
        }

        if (null !== $query->search) {
            $qb->andWhere('LOWER(u.fullName) LIKE :search OR LOWER(u.email) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($query->search).'%');
        }

        $users = array_values(array_filter(
            $qb->getQuery()->getResult(),
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));

        usort($users, function (User $left, User $right) use ($query): int {
            $leftValue = 'birthday' === $query->sort ? $left->getBirthday()?->format('Y-m-d') ?? '' : $left->getFullName();
            $rightValue = 'birthday' === $query->sort ? $right->getBirthday()?->format('Y-m-d') ?? '' : $right->getFullName();

            return 'desc' === $query->direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        return $this->apiInput->paginate(array_map($this->apiView->publicUser(...), $users), $query->page, $query->perPage);
    }

    public function birthdays(DirectoryBirthdaysQueryDto $query): array
    {
        $qb = $this->userRepository->createActiveWithRelationsQb('u')
            ->andWhere('u.birthday IS NOT NULL');

        if (null !== $query->userId) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $query->userId);
        }

        if (null !== $query->professionId) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query->professionId);
        }

        if (null !== $query->departmentId) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query->departmentId);
        }

        $dateFrom = null !== $query->dateFrom ? $this->apiInput->optionalDate($query->dateFrom, 'dateFrom') : null;
        $dateTo = null !== $query->dateTo ? $this->apiInput->optionalDate($query->dateTo, 'dateTo') : null;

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

        usort($users, function (User $left, User $right) use ($query): int {
            $leftValue = 'fullName' === $query->sort ? $left->getFullName() : $left->getBirthday()?->format('Y-m-d') ?? '';
            $rightValue = 'fullName' === $query->sort ? $right->getFullName() : $right->getBirthday()?->format('Y-m-d') ?? '';

            return 'desc' === $query->direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        $items = array_map(static fn (array $user): array => [
            'user' => $user,
            'birthday' => $user['birthday'],
        ], array_map($this->apiView->publicUser(...), $users));

        return $this->apiInput->paginate($items, $query->page, $query->perPage);
    }

    public function vacations(DirectoryVacationsQueryDto $query): array
    {
        $qb = $this->vacationRepository->createActiveWithRelationsQb('v');

        if (null !== $query->userId) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $query->userId);
        }

        if (null !== $query->professionId) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $query->professionId);
        }

        if (null !== $query->departmentId) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $query->departmentId);
        }

        $dateFrom = null !== $query->dateFrom ? $this->apiInput->optionalDate($query->dateFrom, 'dateFrom') : null;
        $dateTo = null !== $query->dateTo ? $this->apiInput->optionalDate($query->dateTo, 'dateTo') : null;

        if ($dateFrom) {
            $qb->andWhere('v.endDate >= :dateFrom')->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo) {
            $qb->andWhere('v.startDate <= :dateTo')->setParameter('dateTo', $dateTo);
        }

        $items = array_map($this->apiView->vacation(...), $qb->getQuery()->getResult());
        usort($items, static function (array $left, array $right) use ($query): int {
            $comparison = strcmp($left[$query->sort], $right[$query->sort]);

            return 'desc' === $query->direction ? -$comparison : $comparison;
        });

        return $this->apiInput->paginate($items, $query->page, $query->perPage);
    }

    public function shiftTypes(): array
    {
        return array_map(
            $this->apiView->shiftType(...),
            $this->shiftTypeRepository->findActiveOrderedByName(),
        );
    }

    public function departments(): array
    {
        return array_map(
            $this->apiView->department(...),
            $this->departmentRepository->findActiveOrderedByName(),
        );
    }

    public function professions(): array
    {
        return array_map(
            $this->apiView->profession(...),
            $this->professionRepository->findActiveOrderedByName(),
        );
    }
}

