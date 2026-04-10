<?php

namespace App\Service;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use DateTimeInterface;

final class ApiViewService
{
    public function user(User $user): array
    {
        return [
            'id' => $user->getId()->toRfc4122(),
            'email' => $user->getEmail(),
            'fullName' => $user->getFullName(),
            'birthday' => $this->date($user->getBirthday()),
            'roles' => $user->getRoles(),
            'isActive' => $user->isActive(),
            'profession' => $this->profession($user->getProfession()),
            'department' => $this->department($user->getDepartment()),
            'createdAt' => $this->dateTime($user->getCreatedAt()),
            'updatedAt' => $this->dateTime($user->getUpdatedAt()),
        ];
    }

    public function publicUser(User $user): array
    {
        return [
            'id' => $user->getId()->toRfc4122(),
            'fullName' => $user->getFullName(),
            'birthday' => $this->date($user->getBirthday()),
            'profession' => $this->profession($user->getProfession()),
            'department' => $this->department($user->getDepartment()),
        ];
    }

    public function profession(Profession $profession): array
    {
        return [
            'id' => $profession->getId()->toRfc4122(),
            'name' => $profession->getName(),
            'isActive' => $profession->isActive(),
        ];
    }

    public function department(Department $department): array
    {
        return [
            'id' => $department->getId()->toRfc4122(),
            'name' => $department->getName(),
            'isActive' => $department->isActive(),
        ];
    }

    public function shiftType(ShiftType $shiftType): array
    {
        return [
            'id' => $shiftType->getId()->toRfc4122(),
            'name' => $shiftType->getName(),
            'durationMinutes' => $shiftType->getDurationMinutes(),
            'color' => $shiftType->getColor(),
            'isActive' => $shiftType->isActive(),
        ];
    }

    public function shift(Shift $shift): array
    {
        return [
            'id' => $shift->getId()->toRfc4122(),
            'type' => 'single',
            'startAt' => $this->dateTime($shift->getStartAt()),
            'endAt' => $this->dateTime($shift->getEndAt()),
            'comment' => $shift->getComment(),
            'isActive' => $shift->isActive(),
            'shiftType' => $this->shiftType($shift->getShiftType()),
            'users' => array_map($this->publicUser(...), $shift->getUsers()->toArray()),
            'createdAt' => $this->dateTime($shift->getCreatedAt()),
            'updatedAt' => $this->dateTime($shift->getUpdatedAt()),
        ];
    }

    public function recurringShift(RecurringShift $recurringShift): array
    {
        return [
            'id' => $recurringShift->getId()->toRfc4122(),
            'startTime' => $recurringShift->getStartTime()->format('H:i:s'),
            'endTime' => $recurringShift->getEndTime()->format('H:i:s'),
            'timezone' => $recurringShift->getTimezone(),
            'rrule' => $recurringShift->getRrule(),
            'exDates' => $recurringShift->getExDates(),
            'comment' => $recurringShift->getComment(),
            'isActive' => $recurringShift->isActive(),
            'shiftType' => $this->shiftType($recurringShift->getShiftType()),
            'users' => array_map($this->publicUser(...), $recurringShift->getUsers()->toArray()),
            'createdAt' => $this->dateTime($recurringShift->getCreatedAt()),
            'updatedAt' => $this->dateTime($recurringShift->getUpdatedAt()),
        ];
    }

    public function vacation(Vacation $vacation): array
    {
        return [
            'id' => $vacation->getId()->toRfc4122(),
            'startDate' => $this->date($vacation->getStartDate()),
            'endDate' => $this->date($vacation->getEndDate()),
            'exDates' => $vacation->getExDates(),
            'comment' => $vacation->getComment(),
            'isActive' => $vacation->isActive(),
            'users' => array_map($this->publicUser(...), $vacation->getUsers()->toArray()),
            'createdAt' => $this->dateTime($vacation->getCreatedAt()),
            'updatedAt' => $this->dateTime($vacation->getUpdatedAt()),
        ];
    }

    public function scheduleItem(array $item): array
    {
        return $item;
    }

    public function snapshot(object $entity): array
    {
        return match (true) {
            $entity instanceof User => $this->user($entity),
            $entity instanceof Profession => $this->profession($entity),
            $entity instanceof Department => $this->department($entity),
            $entity instanceof ShiftType => $this->shiftType($entity),
            $entity instanceof Shift => $this->shift($entity),
            $entity instanceof RecurringShift => $this->recurringShift($entity),
            $entity instanceof Vacation => $this->vacation($entity),
            default => ['class' => $entity::class],
        };
    }

    private function date(?DateTimeInterface $dateTime): ?string
    {
        return $dateTime?->format('Y-m-d');
    }

    private function dateTime(?DateTimeInterface $dateTime): ?string
    {
        return $dateTime?->format(DATE_ATOM);
    }
}
