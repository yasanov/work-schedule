<?php

namespace App\Service;

use App\Api\ApiException;
use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use RRule\RRule;

final class ScheduleEntityService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityResolver $entityResolver,
        private readonly ApiInputService $apiInput,
    ) {
    }

    public function createShift(array $data): Shift
    {
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(
            ShiftType::class,
            $this->apiInput->requiredString($data['shiftTypeId'] ?? null, 'shiftTypeId'),
            'РўРёРї СЃРјРµРЅС‹ РЅРµ РЅР°Р№РґРµРЅ.',
        );
        $startAt = $this->apiInput->requiredDateTime($data['startAt'] ?? '', 'startAt');
        $endAt = $this->apiInput->requiredDateTime($data['endAt'] ?? '', 'endAt');
        if ($endAt <= $startAt) {
            throw new ApiException(400, 'РџРѕР»Рµ "endAt" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ Р±РѕР»СЊС€Рµ "startAt".');
        }

        $shift = new Shift($shiftType, $startAt, $endAt);
        $shift->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $this->syncUsers(
            $shift->getUsers(),
            $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')),
            [$shift, 'addUser'],
            [$shift, 'removeUser'],
        );
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $shift->deactivate();
        }

        $this->entityManager->persist($shift);

        return $shift;
    }

    public function updateShift(Shift $shift, array $data): void
    {
        if (array_key_exists('shiftTypeId', $data)) {
            $shift->setShiftType($this->entityResolver->get(
                ShiftType::class,
                $this->apiInput->requiredString($data['shiftTypeId'], 'shiftTypeId'),
                'РўРёРї СЃРјРµРЅС‹ РЅРµ РЅР°Р№РґРµРЅ.',
            ));
        }
        if (array_key_exists('startAt', $data)) {
            $shift->setStartAt($this->apiInput->requiredDateTime($data['startAt'], 'startAt'));
        }
        if (array_key_exists('endAt', $data)) {
            $shift->setEndAt($this->apiInput->requiredDateTime($data['endAt'], 'endAt'));
        }
        if ($shift->getEndAt() <= $shift->getStartAt()) {
            throw new ApiException(400, 'РџРѕР»Рµ "endAt" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ Р±РѕР»СЊС€Рµ "startAt".');
        }
        if (array_key_exists('comment', $data)) {
            $shift->setComment($this->apiInput->optionalString($data['comment']));
        }
        if (array_key_exists('userIds', $data)) {
            $this->syncUsers(
                $shift->getUsers(),
                $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')),
                [$shift, 'addUser'],
                [$shift, 'removeUser'],
            );
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $shift->activate() : $shift->deactivate();
        }
    }

    public function deleteShift(Shift $shift): void
    {
        $shift->deactivate();
    }

    public function createRecurringShift(array $data): RecurringShift
    {
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(
            ShiftType::class,
            $this->apiInput->requiredString($data['shiftTypeId'] ?? null, 'shiftTypeId'),
            'РўРёРї СЃРјРµРЅС‹ РЅРµ РЅР°Р№РґРµРЅ.',
        );
        $rrule = $this->apiInput->requiredString($data['rrule'] ?? null, 'rrule');
        $this->validateRrule($rrule);

        $entity = new RecurringShift(
            $shiftType,
            $this->parseTime($data['startTime'] ?? null, 'startTime'),
            $this->parseTime($data['endTime'] ?? null, 'endTime'),
            $rrule,
            $this->parseTimezone($data['timezone'] ?? null),
        );
        $entity->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $entity->setExDates($this->normalizeDateTimes($data['exDates'] ?? []));
        $this->syncUsers(
            $entity->getUsers(),
            $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')),
            [$entity, 'addUser'],
            [$entity, 'removeUser'],
        );
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $entity->deactivate();
        }

        $this->entityManager->persist($entity);

        return $entity;
    }

    public function updateRecurringShift(RecurringShift $entity, array $data): void
    {
        if (array_key_exists('shiftTypeId', $data)) {
            $entity->setShiftType($this->entityResolver->get(
                ShiftType::class,
                $this->apiInput->requiredString($data['shiftTypeId'], 'shiftTypeId'),
                'РўРёРї СЃРјРµРЅС‹ РЅРµ РЅР°Р№РґРµРЅ.',
            ));
        }
        if (array_key_exists('startTime', $data)) {
            $entity->setStartTime($this->parseTime($data['startTime'], 'startTime'));
        }
        if (array_key_exists('endTime', $data)) {
            $entity->setEndTime($this->parseTime($data['endTime'], 'endTime'));
        }
        if (array_key_exists('timezone', $data)) {
            $entity->setTimezone($this->parseTimezone($data['timezone']));
        }
        if (array_key_exists('rrule', $data)) {
            $rrule = $this->apiInput->requiredString($data['rrule'], 'rrule');
            $this->validateRrule($rrule);
            $entity->setRrule($rrule);
        }
        if (array_key_exists('exDates', $data)) {
            $entity->setExDates($this->normalizeDateTimes($data['exDates']));
        }
        if (array_key_exists('comment', $data)) {
            $entity->setComment($this->apiInput->optionalString($data['comment']));
        }
        if (array_key_exists('userIds', $data)) {
            $this->syncUsers(
                $entity->getUsers(),
                $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')),
                [$entity, 'addUser'],
                [$entity, 'removeUser'],
            );
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $entity->activate() : $entity->deactivate();
        }
    }

    public function deleteRecurringShift(RecurringShift $entity): void
    {
        $entity->deactivate();
    }

    public function createVacation(array $data): Vacation
    {
        $startDate = $this->apiInput->requiredDate($data['startDate'] ?? '', 'startDate');
        $endDate = $this->apiInput->requiredDate($data['endDate'] ?? '', 'endDate');
        if ($endDate < $startDate) {
            throw new ApiException(400, 'РџРѕР»Рµ "endDate" РЅРµ РјРѕР¶РµС‚ Р±С‹С‚СЊ СЂР°РЅСЊС€Рµ "startDate".');
        }

        $entity = new Vacation($startDate, $endDate);
        $entity->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $entity->setExDates($this->normalizeDates($data['exDates'] ?? []));
        $this->syncUsers(
            $entity->getUsers(),
            $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')),
            [$entity, 'addUser'],
            [$entity, 'removeUser'],
        );
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $entity->deactivate();
        }

        $this->entityManager->persist($entity);

        return $entity;
    }

    public function updateVacation(Vacation $entity, array $data): void
    {
        if (array_key_exists('startDate', $data)) {
            $entity->setStartDate($this->apiInput->requiredDate($data['startDate'], 'startDate'));
        }
        if (array_key_exists('endDate', $data)) {
            $entity->setEndDate($this->apiInput->requiredDate($data['endDate'], 'endDate'));
        }
        if ($entity->getEndDate() < $entity->getStartDate()) {
            throw new ApiException(400, 'РџРѕР»Рµ "endDate" РЅРµ РјРѕР¶РµС‚ Р±С‹С‚СЊ СЂР°РЅСЊС€Рµ "startDate".');
        }
        if (array_key_exists('comment', $data)) {
            $entity->setComment($this->apiInput->optionalString($data['comment']));
        }
        if (array_key_exists('exDates', $data)) {
            $entity->setExDates($this->normalizeDates($data['exDates']));
        }
        if (array_key_exists('userIds', $data)) {
            $this->syncUsers(
                $entity->getUsers(),
                $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')),
                [$entity, 'addUser'],
                [$entity, 'removeUser'],
            );
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $entity->activate() : $entity->deactivate();
        }
    }

    public function deleteVacation(Vacation $entity): void
    {
        $entity->deactivate();
    }

    private function parseTime(mixed $value, string $field): DateTimeImmutable
    {
        if (!is_string($value)) {
            throw new ApiException(400, sprintf('РџРѕР»Рµ "%s" РѕР±СЏР·Р°С‚РµР»СЊРЅРѕ.', $field));
        }

        $time = DateTimeImmutable::createFromFormat('H:i:s', $value) ?: DateTimeImmutable::createFromFormat('H:i', $value);
        if (!$time) {
            throw new ApiException(400, sprintf('РџРѕР»Рµ "%s" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РІСЂРµРјРµРЅРµРј РІ С„РѕСЂРјР°С‚Рµ HH:MM РёР»Рё HH:MM:SS.', $field));
        }

        return $time;
    }

    /** @return list<string> */
    private function normalizeDates(mixed $value): array
    {
        if (!is_array($value)) {
            throw new ApiException(400, 'РџРѕР»Рµ "exDates" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РјР°СЃСЃРёРІРѕРј.');
        }

        $result = [];
        foreach ($value as $item) {
            $result[] = $this->apiInput->requiredDate((string) $item, 'exDates')->format('Y-m-d');
        }

        return array_values(array_unique($result));
    }

    /** @return list<string> */
    private function normalizeDateTimes(mixed $value): array
    {
        if (!is_array($value)) {
            throw new ApiException(400, 'РџРѕР»Рµ "exDates" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РјР°СЃСЃРёРІРѕРј.');
        }

        $result = [];
        foreach ($value as $item) {
            $result[] = $this->apiInput->requiredDateTime((string) $item, 'exDates')->format(DATE_ATOM);
        }

        return array_values(array_unique($result));
    }

    private function validateRrule(string $rrule): void
    {
        if (!str_contains(strtoupper($rrule), 'DTSTART')) {
            throw new ApiException(400, 'RRULE РґРѕР»Р¶РµРЅ СЃРѕРґРµСЂР¶Р°С‚СЊ DTSTART.');
        }

        try {
            new RRule($rrule);
        } catch (\Throwable $exception) {
            throw new ApiException(400, 'РќРµРєРѕСЂСЂРµРєС‚РЅС‹Р№ RRULE.', previous: $exception);
        }
    }

    private function parseTimezone(mixed $value): string
    {
        $timezone = $this->apiInput->requiredString($value, 'timezone');

        try {
            new DateTimeZone($timezone);
        } catch (\Throwable $exception) {
            throw new ApiException(400, 'РџРѕР»Рµ "timezone" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РєРѕСЂСЂРµРєС‚РЅС‹Рј РёРґРµРЅС‚РёС„РёРєР°С‚РѕСЂРѕРј РІСЂРµРјРµРЅРЅРѕР№ Р·РѕРЅС‹.', previous: $exception);
        }

        return $timezone;
    }

    /** @param list<User> $users */
    private function syncUsers(Collection $currentUsers, array $users, callable $addUser, callable $removeUser): void
    {
        foreach ($currentUsers->toArray() as $existingUser) {
            $removeUser($existingUser);
        }

        foreach ($users as $user) {
            $addUser($user);
        }
    }
}
