<?php

namespace App\Service;

use App\Entity\Shift;
use App\Entity\User;
use App\Entity\Vacation;
use Doctrine\ORM\EntityManagerInterface;

final class ShiftWarningService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** @return list<array{level: string, code: string, message: string, userIds: list<string>}> */
    public function buildWarnings(Shift $shift): array
    {
        $userIds = array_map(static fn (User $user): string => $user->getId()->toRfc4122(), $shift->getUsers()->toArray());
        if ([] === $userIds) {
            return [];
        }

        $qb = $this->entityManager->createQueryBuilder()
            ->select('v', 'vu')
            ->from(Vacation::class, 'v')
            ->join('v.users', 'vu')
            ->where('v.isActive = true')
            ->andWhere('vu.id IN (:userIds)')
            ->andWhere('v.startDate <= :shiftEndDate')
            ->andWhere('v.endDate >= :shiftStartDate')
            ->setParameter('userIds', $userIds)
            ->setParameter('shiftStartDate', $shift->getStartAt()->setTime(0, 0, 0))
            ->setParameter('shiftEndDate', $shift->getEndAt()->setTime(23, 59, 59));

        $vacationUserIds = [];
        foreach ($qb->getQuery()->getResult() as $vacation) {
            if (!$vacation instanceof Vacation) {
                continue;
            }

            $excludedDates = array_flip($vacation->getExDates());
            foreach ($vacation->getUsers() as $vacationUser) {
                $vacationUserId = $vacationUser->getId()->toRfc4122();
                if (!in_array($vacationUserId, $userIds, true)) {
                    continue;
                }

                $cursor = $vacation->getStartDate()->setTime(0, 0, 0);
                $vacationEnd = $vacation->getEndDate()->setTime(23, 59, 59);
                while ($cursor <= $vacationEnd) {
                    $dayStart = $cursor->setTime(0, 0, 0);
                    $dayEnd = $cursor->setTime(23, 59, 59);
                    if (!isset($excludedDates[$cursor->format('Y-m-d')]) && $shift->getStartAt() <= $dayEnd && $shift->getEndAt() >= $dayStart) {
                        $vacationUserIds[] = $vacationUserId;
                        break;
                    }
                    $cursor = $cursor->modify('+1 day')->setTime(0, 0, 0);
                }
            }
        }

        $birthdayUserIds = [];
        foreach ($shift->getUsers() as $user) {
            if (null === $user->getBirthday()) {
                continue;
            }

            $birthdayMonthDay = $user->getBirthday()->format('m-d');
            $cursor = $shift->getStartAt()->setTime(0, 0, 0);
            $endCursor = $shift->getEndAt()->setTime(23, 59, 59);
            while ($cursor <= $endCursor) {
                if ($cursor->format('m-d') === $birthdayMonthDay) {
                    $birthdayUserIds[] = $user->getId()->toRfc4122();
                    break;
                }
                $cursor = $cursor->modify('+1 day')->setTime(0, 0, 0);
            }
        }

        $warnings = [];
        $vacationUserIds = array_values(array_unique($vacationUserIds));
        if ([] !== $vacationUserIds) {
            $warnings[] = [
                'level' => 'warning',
                'code' => 'shift_overlaps_vacation',
                'message' => 'Смена пересекается с отпуском. Сохранение не заблокировано.',
                'userIds' => $vacationUserIds,
            ];
        }

        $birthdayUserIds = array_values(array_unique($birthdayUserIds));
        if ([] !== $birthdayUserIds) {
            $warnings[] = [
                'level' => 'info',
                'code' => 'shift_overlaps_birthday',
                'message' => 'Смена совпадает с днем рождения сотрудника. Сохранение не заблокировано.',
                'userIds' => $birthdayUserIds,
            ];
        }

        return $warnings;
    }
}
