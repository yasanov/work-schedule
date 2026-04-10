<?php

namespace App\Controller\Api\Admin;

use App\Api\ApiException;
use App\Controller\Api\BaseApiController;
use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use App\Service\ApiInputService;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use DateTimeImmutable;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use RRule\RRule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
final class ScheduleEntityController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityResolver $entityResolver,
        private readonly ApiInputService $apiInput,
        private readonly ApiViewService $apiView,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('/shifts', name: 'api_admin_shifts_index', methods: ['GET'])]
    public function shifts(): Response
    {
        return $this->success(array_map(
            $this->apiView->shift(...),
            $this->entityManager->getRepository(Shift::class)->findBy(['isActive' => true], ['startAt' => 'ASC']),
        ));
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_show', methods: ['GET'])]
    public function shift(string $id): Response
    {
        return $this->item($this->apiView->shift(
            $this->entityResolver->get(Shift::class, $id, 'Смена не найдена.')
        ));
    }

    #[Route('/shifts', name: 'api_admin_shifts_create', methods: ['POST'])]
    public function createShift(Request $request): Response
    {
        $data = $this->requestData($request);
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(ShiftType::class, $this->apiInput->requiredString($data['shiftTypeId'] ?? null, 'shiftTypeId'), 'Тип смены не найден.');
        $startAt = $this->apiInput->requiredDateTime($data['startAt'] ?? '', 'startAt');
        $endAt = $this->apiInput->requiredDateTime($data['endAt'] ?? '', 'endAt');
        if ($endAt <= $startAt) {
            throw new ApiException(400, 'Поле "endAt" должно быть больше "startAt".');
        }

        $shift = new Shift($shiftType, $startAt, $endAt);
        $shift->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $this->syncUsers($shift->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')), [$shift, 'addUser'], [$shift, 'removeUser']);
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $shift->deactivate();
        }

        $this->entityManager->persist($shift);
        $this->auditLogger->log('created', $shift, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->itemWithWarnings($this->apiView->shift($shift), $this->buildShiftWarnings($shift), 201);
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_update', methods: ['PUT', 'PATCH'])]
    public function updateShift(string $id, Request $request): Response
    {
        /** @var Shift $shift */
        $shift = $this->entityResolver->get(Shift::class, $id, 'Смена не найдена.');
        $before = $this->apiView->shift($shift);
        $data = $this->requestData($request);

        if (array_key_exists('shiftTypeId', $data)) {
            $shift->setShiftType($this->entityResolver->get(ShiftType::class, $this->apiInput->requiredString($data['shiftTypeId'], 'shiftTypeId'), 'Тип смены не найден.'));
        }
        if (array_key_exists('startAt', $data)) {
            $shift->setStartAt($this->apiInput->requiredDateTime($data['startAt'], 'startAt'));
        }
        if (array_key_exists('endAt', $data)) {
            $shift->setEndAt($this->apiInput->requiredDateTime($data['endAt'], 'endAt'));
        }
        if ($shift->getEndAt() <= $shift->getStartAt()) {
            throw new ApiException(400, 'Поле "endAt" должно быть больше "startAt".');
        }
        if (array_key_exists('comment', $data)) {
            $shift->setComment($this->apiInput->optionalString($data['comment']));
        }
        if (array_key_exists('userIds', $data)) {
            $this->syncUsers($shift->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')), [$shift, 'addUser'], [$shift, 'removeUser']);
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $shift->activate() : $shift->deactivate();
        }

        $this->auditLogger->log('updated', $shift, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->itemWithWarnings($this->apiView->shift($shift), $this->buildShiftWarnings($shift));
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_delete', methods: ['DELETE'])]
    public function deleteShift(string $id): Response
    {
        /** @var Shift $shift */
        $shift = $this->entityResolver->get(Shift::class, $id, 'Смена не найдена.');
        $before = $this->apiView->shift($shift);
        $shift->deactivate();
        $this->auditLogger->log('deleted', $shift, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/recurring-shifts', name: 'api_admin_recurring_shifts_index', methods: ['GET'])]
    public function recurringShifts(): Response
    {
        return $this->success(array_map(
            $this->apiView->recurringShift(...),
            $this->entityManager->getRepository(RecurringShift::class)->findBy(['isActive' => true], ['createdAt' => 'ASC']),
        ));
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_show', methods: ['GET'])]
    public function recurringShift(string $id): Response
    {
        return $this->item($this->apiView->recurringShift(
            $this->entityResolver->get(RecurringShift::class, $id, 'Повторяющаяся смена не найдена.')
        ));
    }

    #[Route('/recurring-shifts', name: 'api_admin_recurring_shifts_create', methods: ['POST'])]
    public function createRecurringShift(Request $request): Response
    {
        $data = $this->requestData($request);
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(ShiftType::class, $this->apiInput->requiredString($data['shiftTypeId'] ?? null, 'shiftTypeId'), 'Тип смены не найден.');
        $rrule = $this->apiInput->requiredString($data['rrule'] ?? null, 'rrule');
        $this->validateRrule($rrule);

        $entity = new RecurringShift(
            $shiftType,
            $this->parseTime($data['startTime'] ?? null, 'startTime'),
            $this->parseTime($data['endTime'] ?? null, 'endTime'),
            $rrule,
            $this->apiInput->requiredString($data['timezone'] ?? null, 'timezone'),
        );
        $entity->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $entity->setExDates($this->normalizeDateTimes($data['exDates'] ?? []));
        $this->syncUsers($entity->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')), [$entity, 'addUser'], [$entity, 'removeUser']);
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $entity->deactivate();
        }

        $this->entityManager->persist($entity);
        $this->auditLogger->log('created', $entity, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->recurringShift($entity), 201);
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_update', methods: ['PUT', 'PATCH'])]
    public function updateRecurringShift(string $id, Request $request): Response
    {
        /** @var RecurringShift $entity */
        $entity = $this->entityResolver->get(RecurringShift::class, $id, 'Повторяющаяся смена не найдена.');
        $before = $this->apiView->recurringShift($entity);
        $data = $this->requestData($request);

        if (array_key_exists('shiftTypeId', $data)) {
            $entity->setShiftType($this->entityResolver->get(ShiftType::class, $this->apiInput->requiredString($data['shiftTypeId'], 'shiftTypeId'), 'Тип смены не найден.'));
        }
        if (array_key_exists('startTime', $data)) {
            $entity->setStartTime($this->parseTime($data['startTime'], 'startTime'));
        }
        if (array_key_exists('endTime', $data)) {
            $entity->setEndTime($this->parseTime($data['endTime'], 'endTime'));
        }
        if (array_key_exists('timezone', $data)) {
            $entity->setTimezone($this->apiInput->requiredString($data['timezone'], 'timezone'));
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
            $this->syncUsers($entity->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')), [$entity, 'addUser'], [$entity, 'removeUser']);
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $entity->activate() : $entity->deactivate();
        }

        $this->auditLogger->log('updated', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->recurringShift($entity));
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_delete', methods: ['DELETE'])]
    public function deleteRecurringShift(string $id): Response
    {
        /** @var RecurringShift $entity */
        $entity = $this->entityResolver->get(RecurringShift::class, $id, 'Повторяющаяся смена не найдена.');
        $before = $this->apiView->recurringShift($entity);
        $entity->deactivate();
        $this->auditLogger->log('deleted', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/vacations', name: 'api_admin_vacations_index', methods: ['GET'])]
    public function vacations(): Response
    {
        return $this->success(array_map(
            $this->apiView->vacation(...),
            $this->entityManager->getRepository(Vacation::class)->findBy(['isActive' => true], ['startDate' => 'ASC']),
        ));
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_show', methods: ['GET'])]
    public function vacation(string $id): Response
    {
        return $this->item($this->apiView->vacation(
            $this->entityResolver->get(Vacation::class, $id, 'Отпуск не найден.')
        ));
    }

    #[Route('/vacations', name: 'api_admin_vacations_create', methods: ['POST'])]
    public function createVacation(Request $request): Response
    {
        $data = $this->requestData($request);
        $startDate = $this->apiInput->requiredDate($data['startDate'] ?? '', 'startDate');
        $endDate = $this->apiInput->requiredDate($data['endDate'] ?? '', 'endDate');
        if ($endDate < $startDate) {
            throw new ApiException(400, 'Поле "endDate" не может быть раньше "startDate".');
        }

        $entity = new Vacation($startDate, $endDate);
        $entity->setComment($this->apiInput->optionalString($data['comment'] ?? null));
        $entity->setExDates($this->normalizeDates($data['exDates'] ?? []));
        $this->syncUsers($entity->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'] ?? null, 'userIds')), [$entity, 'addUser'], [$entity, 'removeUser']);
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $entity->deactivate();
        }

        $this->entityManager->persist($entity);
        $this->auditLogger->log('created', $entity, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->vacation($entity), 201);
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_update', methods: ['PUT', 'PATCH'])]
    public function updateVacation(string $id, Request $request): Response
    {
        /** @var Vacation $entity */
        $entity = $this->entityResolver->get(Vacation::class, $id, 'Отпуск не найден.');
        $before = $this->apiView->vacation($entity);
        $data = $this->requestData($request);

        if (array_key_exists('startDate', $data)) {
            $entity->setStartDate($this->apiInput->requiredDate($data['startDate'], 'startDate'));
        }
        if (array_key_exists('endDate', $data)) {
            $entity->setEndDate($this->apiInput->requiredDate($data['endDate'], 'endDate'));
        }
        if ($entity->getEndDate() < $entity->getStartDate()) {
            throw new ApiException(400, 'Поле "endDate" не может быть раньше "startDate".');
        }
        if (array_key_exists('comment', $data)) {
            $entity->setComment($this->apiInput->optionalString($data['comment']));
        }
        if (array_key_exists('exDates', $data)) {
            $entity->setExDates($this->normalizeDates($data['exDates']));
        }
        if (array_key_exists('userIds', $data)) {
            $this->syncUsers($entity->getUsers(), $this->entityResolver->users($this->apiInput->requiredStringList($data['userIds'], 'userIds')), [$entity, 'addUser'], [$entity, 'removeUser']);
        }
        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $entity->activate() : $entity->deactivate();
        }

        $this->auditLogger->log('updated', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->vacation($entity));
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_delete', methods: ['DELETE'])]
    public function deleteVacation(string $id): Response
    {
        /** @var Vacation $entity */
        $entity = $this->entityResolver->get(Vacation::class, $id, 'Отпуск не найден.');
        $before = $this->apiView->vacation($entity);
        $entity->deactivate();
        $this->auditLogger->log('deleted', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->empty();
    }

    private function parseTime(mixed $value, string $field): DateTimeImmutable
    {
        if (!is_string($value)) {
            throw new ApiException(400, sprintf('Поле "%s" обязательно.', $field));
        }

        $time = DateTimeImmutable::createFromFormat('H:i:s', $value) ?: DateTimeImmutable::createFromFormat('H:i', $value);
        if (!$time) {
            throw new ApiException(400, sprintf('Поле "%s" должно быть временем в формате HH:MM или HH:MM:SS.', $field));
        }

        return $time;
    }

    /** @return list<string> */
    private function normalizeDates(mixed $value): array
    {
        if (!is_array($value)) {
            throw new ApiException(400, 'Поле "exDates" должно быть массивом.');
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
            throw new ApiException(400, 'Поле "exDates" должно быть массивом.');
        }

        $result = [];
        foreach ($value as $item) {
            $result[] = $this->apiInput->requiredDateTime((string) $item, 'exDates')->format(DATE_ATOM);
        }

        return array_values(array_unique($result));
    }

    private function validateRrule(string $rrule): void
    {
        try {
            new RRule($rrule);
        } catch (\Throwable $exception) {
            throw new ApiException(400, 'Некорректный RRULE.', previous: $exception);
        }
    }

    /** @return list<array{level: string, code: string, message: string, userIds: list<string>}> */
    private function buildShiftWarnings(Shift $shift): array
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

    private function itemWithWarnings(array $data, array $warnings, int $status = 200): JsonResponse
    {
        if ([] === $warnings) {
            return $this->item($data, $status);
        }

        return $this->json([
            'data' => $data,
            'meta' => ['warnings' => $warnings],
        ], $status);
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
