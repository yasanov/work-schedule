<?php

namespace App\Service;

use App\Entity\RecurringShift;
use App\Entity\User;
use App\Repository\ScheduleReadRepository;
use App\Repository\VacationRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RRule\RRule;

final class ScheduleService
{
    public function __construct(
        private readonly ScheduleReadRepository $scheduleReadRepository,
        private readonly VacationRepository $vacationRepository,
        private readonly ScheduleItemFactory $scheduleItemFactory,
    ) {
    }

    public function getSchedule(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $items = [];
        $vacations = $this->vacationRepository->findActiveInRange($dateFrom, $dateTo, $filters);
        $vacationIntervalsByUser = $this->buildVacationIntervalsByUser($vacations);

        foreach ($this->scheduleReadRepository->findActiveSingleShifts($dateFrom, $dateTo, $filters) as $shift) {
            $availableUsers = $this->filterUsersWithoutVacationOverlap(
                $shift->getStartAt(),
                $shift->getEndAt(),
                $shift->getUsers()->toArray(),
                $vacationIntervalsByUser,
            );
            if ([] === $availableUsers) {
                continue;
            }

            $items[] = $this->scheduleItemFactory->shift(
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

        foreach ($this->scheduleReadRepository->findActiveRecurringShifts($filters) as $recurringShift) {
            foreach ($this->expandRecurringShift($recurringShift, $dateFrom, $dateTo, $vacationIntervalsByUser) as $occurrence) {
                $items[] = $occurrence;
            }
        }

        foreach ($vacations as $vacation) {
            $items[] = $this->scheduleItemFactory->vacation($vacation);
        }

        foreach ($this->findBirthdays($dateFrom, $dateTo, $filters) as $birthdayItem) {
            $items[] = $birthdayItem;
        }

        usort($items, static fn (array $left, array $right): int => strcmp($left['startAt'], $right['startAt']));

        return $items;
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

            $items[] = $this->scheduleItemFactory->shift(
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

    /** @return list<array<string, mixed>> */
    private function findBirthdays(DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo, array $filters): array
    {
        $users = $this->scheduleReadRepository->findActiveBirthdayUsers($filters);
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

            $items[] = $this->scheduleItemFactory->birthday($user, $birthdayDate);
        }

        return $items;
    }

    /** @param list<\App\Entity\Vacation> $vacations */
    private function buildVacationIntervalsByUser(array $vacations): array
    {
        $intervals = [];

        foreach ($vacations as $vacation) {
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
}

