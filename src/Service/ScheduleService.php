<?php

namespace App\Service;

use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use RRule\RRule;

final class ScheduleService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiViewService $apiViewService,
    ) {
    }

    public function getSchedule(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $items = [];
        $vacationIntervalsByUser = $this->buildVacationIntervalsByUser($dateFrom, $dateTo, $filters);

        foreach ($this->findSingleShifts($dateFrom, $dateTo, $filters) as $shift) {
            $availableUsers = $this->filterUsersWithoutVacationOverlap(
                $shift->getStartAt(),
                $shift->getEndAt(),
                $shift->getUsers()->toArray(),
                $vacationIntervalsByUser,
            );
            if ([] === $availableUsers) {
                continue;
            }

            $items[] = $this->mapShiftItem(
                $shift->getId()->toRfc4122(),
                'single',
                $shift->getId()->toRfc4122(),
                $shift->getStartAt(),
                $shift->getEndAt(),
                $shift->getComment(),
                $shift->getShiftType(),
                $availableUsers,
            );
        }

        foreach ($this->findRecurringShifts($filters) as $recurringShift) {
            foreach ($this->expandRecurringShift($recurringShift, $dateFrom, $dateTo, $vacationIntervalsByUser) as $occurrence) {
                $items[] = $occurrence;
            }
        }

        foreach ($this->findVacations($dateFrom, $dateTo, $filters) as $vacation) {
            $items[] = $this->mapVacationItem($vacation);
        }

        foreach ($this->findBirthdays($dateFrom, $dateTo, $filters) as $birthdayItem) {
            $items[] = $birthdayItem;
        }

        usort($items, static fn (array $left, array $right): int => strcmp($left['startAt'], $right['startAt']));

        return $items;
    }

    /** @return list<Shift> */
    private function findSingleShifts(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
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
    private function findRecurringShifts(array $filters): array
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

    /** @return list<array<string, mixed>> */
    private function expandRecurringShift(RecurringShift $recurringShift, DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $vacationIntervalsByUser): array
    {
        $rangeStart = $dateFrom->setTime(0, 0);
        $rangeEnd = $dateTo->setTime(23, 59, 59);

        $occurrences = (new RRule($recurringShift->getRrule()))->getOccurrencesBetween($rangeStart, $rangeEnd);
        $exDates = array_flip($recurringShift->getExDates());
        $timezone = new DateTimeZone($recurringShift->getTimezone());
        $duration = $this->buildDuration($recurringShift->getStartTime(), $recurringShift->getEndTime());
        $items = [];

        foreach ($occurrences as $occurrence) {
            $localizedStart = DateTimeImmutable::createFromInterface($occurrence)
                ->setTimezone($timezone)
                ->setTime(
                    (int) $recurringShift->getStartTime()->format('H'),
                    (int) $recurringShift->getStartTime()->format('i'),
                    (int) $recurringShift->getStartTime()->format('s'),
                );

            $utcStart = $localizedStart->setTimezone(new DateTimeZone('UTC'));
            $utcEnd = $this->applyDuration($utcStart, $duration);
            $occurrenceKey = $utcStart->format(DATE_ATOM);

            if (isset($exDates[$occurrenceKey])) {
                continue;
            }
            $availableUsers = $this->filterUsersWithoutVacationOverlap(
                $utcStart,
                $utcEnd,
                $recurringShift->getUsers()->toArray(),
                $vacationIntervalsByUser,
            );
            if ([] === $availableUsers) {
                continue;
            }

            $items[] = $this->mapShiftItem(
                sprintf('%s:%s', $recurringShift->getId()->toRfc4122(), $utcStart->format('YmdHis')),
                'recurring',
                $recurringShift->getId()->toRfc4122(),
                $utcStart,
                $utcEnd,
                $recurringShift->getComment(),
                $recurringShift->getShiftType(),
                $availableUsers,
            );
        }

        return $items;
    }

    /** @return list<Vacation> */
    private function findVacations(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('v')
            ->from(Vacation::class, 'v')
            ->join('v.users', 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('v.isActive = true')
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true')
            ->andWhere('v.startDate <= :dateTo')
            ->andWhere('v.endDate >= :dateFrom')
            ->setParameter('dateFrom', $dateFrom->setTime(0, 0, 0))
            ->setParameter('dateTo', $dateTo->setTime(23, 59, 59));

        $this->applyUserFilters($qb, $filters, 'u', '');

        return $qb->getQuery()->getResult();
    }

    /** @return list<array<string, mixed>> */
    private function findBirthdays(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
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

        $users = $qb->getQuery()->getResult();
        $items = [];
        $startOrdinal = (int) $dateFrom->format('md');
        $endOrdinal = (int) $dateTo->format('md');

        foreach ($users as $user) {
            if (
                !$user instanceof User
                || null === $user->getBirthday()
                || in_array('ROLE_ADMIN', $user->getRoles(), true)
            ) {
                continue;
            }

            $birthdayOrdinal = (int) $user->getBirthday()->format('md');
            $inRange = $startOrdinal <= $endOrdinal
                ? $birthdayOrdinal >= $startOrdinal && $birthdayOrdinal <= $endOrdinal
                : $birthdayOrdinal >= $startOrdinal || $birthdayOrdinal <= $endOrdinal;
            if (!$inRange) {
                continue;
            }

            $birthdayDate = $this->resolveBirthdayDateInRange($user->getBirthday(), $dateFrom, $dateTo);
            if (null === $birthdayDate) {
                continue;
            }

            $items[] = [
                'id' => sprintf('birthday:%s:%s', $user->getId()->toRfc4122(), $birthdayDate->format('Ymd')),
                'type' => 'birthday',
                'sourceType' => 'birthday',
                'sourceId' => $user->getId()->toRfc4122(),
                'startAt' => $birthdayDate->setTime(0, 0, 0)->format(DATE_ATOM),
                'endAt' => $birthdayDate->setTime(23, 59, 59)->format(DATE_ATOM),
                'comment' => 'День рождения сотрудника',
                'shiftType' => null,
                'users' => [$this->apiViewService->publicUser($user)],
            ];
        }

        return $items;
    }

    private function mapVacationItem(Vacation $vacation): array
    {
        return [
            'id' => $vacation->getId()->toRfc4122(),
            'type' => 'vacation',
            'sourceType' => 'vacation',
            'sourceId' => $vacation->getId()->toRfc4122(),
            'startAt' => $vacation->getStartDate()->setTime(0, 0, 0)->format(DATE_ATOM),
            'endAt' => $vacation->getEndDate()->setTime(23, 59, 59)->format(DATE_ATOM),
            'comment' => $vacation->getComment(),
            'shiftType' => null,
            'users' => array_map($this->apiViewService->publicUser(...), $vacation->getUsers()->toArray()),
            'exDates' => $vacation->getExDates(),
        ];
    }

    /**
     * @param list<User> $users
     */
    private function mapShiftItem(
        string $id,
        string $sourceType,
        string $sourceId,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        ?string $comment,
        ShiftType $shiftType,
        array $users,
    ): array {
        return [
            'id' => $id,
            'type' => 'shift',
            'sourceType' => $sourceType,
            'sourceId' => $sourceId,
            'startAt' => $startAt->format(DATE_ATOM),
            'endAt' => $endAt->format(DATE_ATOM),
            'comment' => $comment,
            'shiftType' => $this->apiViewService->shiftType($shiftType),
            'users' => array_map($this->apiViewService->publicUser(...), $users),
        ];
    }

    /** @return array<string, list<array{startAt: DateTimeImmutable, endAt: DateTimeImmutable}>> */
    private function buildVacationIntervalsByUser(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $intervals = [];

        foreach ($this->findVacations($dateFrom, $dateTo, $filters) as $vacation) {
            $excludedDates = array_flip($vacation->getExDates());
            foreach ($vacation->getUsers() as $user) {
                $key = $user->getId()->toRfc4122();
                $cursor = $vacation->getStartDate()->setTime(0, 0, 0);
                $end = $vacation->getEndDate()->setTime(23, 59, 59);

                while ($cursor <= $end) {
                    $dateKey = $cursor->format('Y-m-d');
                    if (!isset($excludedDates[$dateKey])) {
                        $intervals[$key][] = [
                            'startAt' => $cursor,
                            'endAt' => $cursor->setTime(23, 59, 59),
                        ];
                    }
                    $cursor = $cursor->modify('+1 day')->setTime(0, 0, 0);
                }
            }
        }

        return $intervals;
    }

    /**
     * @param list<User> $users
     * @param array<string, list<array{startAt: DateTimeImmutable, endAt: DateTimeImmutable}>> $vacationIntervalsByUser
     *
     * @return list<User>
     */
    private function filterUsersWithoutVacationOverlap(DateTimeImmutable $startAt, DateTimeImmutable $endAt, array $users, array $vacationIntervalsByUser): array
    {
        $availableUsers = [];
        foreach ($users as $user) {
            $userId = $user->getId()->toRfc4122();
            $intervals = $vacationIntervalsByUser[$userId] ?? [];
            $hasOverlap = false;
            foreach ($intervals as $interval) {
                if ($startAt <= $interval['endAt'] && $endAt >= $interval['startAt']) {
                    $hasOverlap = true;
                    break;
                }
            }

            if (!$hasOverlap) {
                $availableUsers[] = $user;
            }
        }

        return $availableUsers;
    }

    private function resolveBirthdayDateInRange(DateTimeInterface $birthday, DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo): ?DateTimeImmutable
    {
        $year = (int) $dateFrom->format('Y');
        $candidate = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%d-%s', $year, $birthday->format('m-d')));
        if ($candidate instanceof DateTimeImmutable && $candidate >= $dateFrom->setTime(0, 0, 0) && $candidate <= $dateTo->setTime(23, 59, 59)) {
            return $candidate;
        }

        $nextYearCandidate = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%d-%s', $year + 1, $birthday->format('m-d')));
        if ($nextYearCandidate instanceof DateTimeImmutable && $nextYearCandidate >= $dateFrom->setTime(0, 0, 0) && $nextYearCandidate <= $dateTo->setTime(23, 59, 59)) {
            return $nextYearCandidate;
        }

        return null;
    }

    private function applyDuration(DateTimeImmutable $start, DateInterval $duration): DateTimeImmutable
    {
        return $start->add($duration);
    }

    private function buildDuration(DateTimeImmutable $startTime, DateTimeImmutable $endTime): DateInterval
    {
        if ($endTime <= $startTime) {
            $endTime = $endTime->modify('+1 day');
        }

        return $startTime->diff($endTime);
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
