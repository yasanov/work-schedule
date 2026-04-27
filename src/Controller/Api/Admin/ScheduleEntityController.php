<?php

namespace App\Controller\Api\Admin;

use App\Controller\Api\BaseApiController;
use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\User;
use App\Entity\Vacation;
use App\Repository\RecurringShiftRepository;
use App\Repository\ShiftRepository;
use App\Repository\VacationRepository;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use App\Service\ScheduleEntityService;
use App\Service\ShiftWarningService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
final class ScheduleEntityController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityResolver $entityResolver,
        private readonly ApiViewService $apiView,
        private readonly AuditLogger $auditLogger,
        private readonly ShiftWarningService $shiftWarningService,
        private readonly ScheduleEntityService $scheduleEntityService,
        private readonly ShiftRepository $shiftRepository,
        private readonly RecurringShiftRepository $recurringShiftRepository,
        private readonly VacationRepository $vacationRepository,
    ) {
    }

    #[Route('/shifts', name: 'api_admin_shifts_index', methods: ['GET'])]
    public function shifts(): Response
    {
        return $this->success(array_map(
            $this->apiView->shift(...),
            $this->shiftRepository->findActiveOrderedByStartAt(),
        ));
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_show', methods: ['GET'])]
    public function shift(string $id): Response
    {
        return $this->item($this->apiView->shift(
            $this->entityResolver->get(Shift::class, $id, 'РЎРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.')
        ));
    }

    #[Route('/shifts', name: 'api_admin_shifts_create', methods: ['POST'])]
    public function createShift(Request $request): Response
    {
        $shift = $this->scheduleEntityService->createShift($this->requestData($request));

        $this->auditLogger->log('created', $shift, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->itemWithWarnings($this->apiView->shift($shift), $this->shiftWarningService->buildWarnings($shift), 201);
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_update', methods: ['PUT', 'PATCH'])]
    public function updateShift(string $id, Request $request): Response
    {
        /** @var Shift $shift */
        $shift = $this->entityResolver->get(Shift::class, $id, 'РЎРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.');
        $before = $this->apiView->shift($shift);

        $this->scheduleEntityService->updateShift($shift, $this->requestData($request));

        $this->auditLogger->log('updated', $shift, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->itemWithWarnings($this->apiView->shift($shift), $this->shiftWarningService->buildWarnings($shift));
    }

    #[Route('/shifts/{id}', name: 'api_admin_shifts_delete', methods: ['DELETE'])]
    public function deleteShift(string $id): Response
    {
        /** @var Shift $shift */
        $shift = $this->entityResolver->get(Shift::class, $id, 'РЎРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.');
        $before = $this->apiView->shift($shift);

        $this->scheduleEntityService->deleteShift($shift);

        $this->auditLogger->log('deleted', $shift, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shift($shift));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/recurring-shifts', name: 'api_admin_recurring_shifts_index', methods: ['GET'])]
    public function recurringShifts(): Response
    {
        return $this->success(array_map(
            $this->apiView->recurringShift(...),
            $this->recurringShiftRepository->findActiveOrderedByCreatedAt(),
        ));
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_show', methods: ['GET'])]
    public function recurringShift(string $id): Response
    {
        return $this->item($this->apiView->recurringShift(
            $this->entityResolver->get(RecurringShift::class, $id, 'РџРѕРІС‚РѕСЂСЏСЋС‰Р°СЏСЃСЏ СЃРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.')
        ));
    }

    #[Route('/recurring-shifts', name: 'api_admin_recurring_shifts_create', methods: ['POST'])]
    public function createRecurringShift(Request $request): Response
    {
        $entity = $this->scheduleEntityService->createRecurringShift($this->requestData($request));

        $this->auditLogger->log('created', $entity, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->recurringShift($entity), 201);
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_update', methods: ['PUT', 'PATCH'])]
    public function updateRecurringShift(string $id, Request $request): Response
    {
        /** @var RecurringShift $entity */
        $entity = $this->entityResolver->get(RecurringShift::class, $id, 'РџРѕРІС‚РѕСЂСЏСЋС‰Р°СЏСЃСЏ СЃРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.');
        $before = $this->apiView->recurringShift($entity);

        $this->scheduleEntityService->updateRecurringShift($entity, $this->requestData($request));

        $this->auditLogger->log('updated', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->recurringShift($entity));
    }

    #[Route('/recurring-shifts/{id}', name: 'api_admin_recurring_shifts_delete', methods: ['DELETE'])]
    public function deleteRecurringShift(string $id): Response
    {
        /** @var RecurringShift $entity */
        $entity = $this->entityResolver->get(RecurringShift::class, $id, 'РџРѕРІС‚РѕСЂСЏСЋС‰Р°СЏСЃСЏ СЃРјРµРЅР° РЅРµ РЅР°Р№РґРµРЅР°.');
        $before = $this->apiView->recurringShift($entity);

        $this->scheduleEntityService->deleteRecurringShift($entity);

        $this->auditLogger->log('deleted', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->recurringShift($entity));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/vacations', name: 'api_admin_vacations_index', methods: ['GET'])]
    public function vacations(): Response
    {
        return $this->success(array_map(
            $this->apiView->vacation(...),
            $this->vacationRepository->findActiveOrderedByStartDate(),
        ));
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_show', methods: ['GET'])]
    public function vacation(string $id): Response
    {
        return $this->item($this->apiView->vacation(
            $this->entityResolver->get(Vacation::class, $id, 'РћС‚РїСѓСЃРє РЅРµ РЅР°Р№РґРµРЅ.')
        ));
    }

    #[Route('/vacations', name: 'api_admin_vacations_create', methods: ['POST'])]
    public function createVacation(Request $request): Response
    {
        $entity = $this->scheduleEntityService->createVacation($this->requestData($request));

        $this->auditLogger->log('created', $entity, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->vacation($entity), 201);
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_update', methods: ['PUT', 'PATCH'])]
    public function updateVacation(string $id, Request $request): Response
    {
        /** @var Vacation $entity */
        $entity = $this->entityResolver->get(Vacation::class, $id, 'РћС‚РїСѓСЃРє РЅРµ РЅР°Р№РґРµРЅ.');
        $before = $this->apiView->vacation($entity);

        $this->scheduleEntityService->updateVacation($entity, $this->requestData($request));

        $this->auditLogger->log('updated', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->item($this->apiView->vacation($entity));
    }

    #[Route('/vacations/{id}', name: 'api_admin_vacations_delete', methods: ['DELETE'])]
    public function deleteVacation(string $id): Response
    {
        /** @var Vacation $entity */
        $entity = $this->entityResolver->get(Vacation::class, $id, 'РћС‚РїСѓСЃРє РЅРµ РЅР°Р№РґРµРЅ.');
        $before = $this->apiView->vacation($entity);

        $this->scheduleEntityService->deleteVacation($entity);

        $this->auditLogger->log('deleted', $entity, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->vacation($entity));
        $this->entityManager->flush();

        return $this->empty();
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
}

