<?php

namespace App\Service;

use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use DateTimeImmutable;

final class ScheduleItemFactory
{
    public function __construct(private readonly ApiViewService $apiViewService)
    {
    }

    public function vacation(Vacation $vacation): array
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

    /** @param list<User> $users */
    public function shift(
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

    public function birthday(User $user, DateTimeImmutable $birthdayDate): array
    {
        return [
            'id' => sprintf('birthday:%s:%s', $user->getId()->toRfc4122(), $birthdayDate->format('Ymd')),
            'type' => 'birthday',
            'sourceType' => 'birthday',
            'sourceId' => $user->getId()->toRfc4122(),
            'startAt' => $birthdayDate->setTime(0, 0, 0)->format(DATE_ATOM),
            'endAt' => $birthdayDate->setTime(23, 59, 59)->format(DATE_ATOM),
            'comment' => 'Р”РµРЅСЊ СЂРѕР¶РґРµРЅРёСЏ СЃРѕС‚СЂСѓРґРЅРёРєР°',
            'shiftType' => null,
            'users' => [$this->apiViewService->publicUser($user)],
        ];
    }
}

