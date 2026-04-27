<?php

namespace App\Controller\Api\Admin;

use App\Controller\Api\BaseApiController;
use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Repository\DepartmentRepository;
use App\Repository\ProfessionRepository;
use App\Repository\ShiftTypeRepository;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use App\Service\ReferenceEntityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
final class ReferenceController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiViewService $apiView,
        private readonly EntityResolver $entityResolver,
        private readonly AuditLogger $auditLogger,
        private readonly ReferenceEntityService $referenceEntityService,
        private readonly ProfessionRepository $professionRepository,
        private readonly DepartmentRepository $departmentRepository,
        private readonly ShiftTypeRepository $shiftTypeRepository,
    ) {
    }

    #[Route('/professions', name: 'api_admin_professions_index', methods: ['GET'])]
    public function professions(): Response
    {
        return $this->success(array_map(
            $this->apiView->profession(...),
            $this->professionRepository->findActiveOrderedByName(),
        ));
    }

    #[Route('/professions/{id}', name: 'api_admin_professions_show', methods: ['GET'])]
    public function profession(string $id): Response
    {
        return $this->item($this->apiView->profession(
            $this->entityResolver->get(Profession::class, $id, 'Профессия не найдена.')
        ));
    }

    #[Route('/professions', name: 'api_admin_professions_create', methods: ['POST'])]
    public function createProfession(Request $request): Response
    {
        $profession = $this->referenceEntityService->createProfession($this->requestData($request));

        $this->entityManager->persist($profession);
        $this->auditLogger->log('created', $profession, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->profession($profession));
        $this->entityManager->flush();

        return $this->item($this->apiView->profession($profession), 201);
    }

    #[Route('/professions/{id}', name: 'api_admin_professions_update', methods: ['PUT', 'PATCH'])]
    public function updateProfession(string $id, Request $request): Response
    {
        /** @var Profession $profession */
        $profession = $this->entityResolver->get(Profession::class, $id, 'Профессия не найдена.');
        $before = $this->apiView->profession($profession);

        $this->referenceEntityService->updateProfession($profession, $this->requestData($request));

        $this->auditLogger->log('updated', $profession, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->profession($profession));
        $this->entityManager->flush();

        return $this->item($this->apiView->profession($profession));
    }

    #[Route('/professions/{id}', name: 'api_admin_professions_delete', methods: ['DELETE'])]
    public function deleteProfession(string $id): Response
    {
        /** @var Profession $profession */
        $profession = $this->entityResolver->get(Profession::class, $id, 'Профессия не найдена.');
        $before = $this->apiView->profession($profession);

        $this->referenceEntityService->deactivateProfession($profession);

        $this->auditLogger->log('deleted', $profession, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->profession($profession));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/departments', name: 'api_admin_departments_index', methods: ['GET'])]
    public function departments(): Response
    {
        return $this->success(array_map(
            $this->apiView->department(...),
            $this->departmentRepository->findActiveOrderedByName(),
        ));
    }

    #[Route('/departments/{id}', name: 'api_admin_departments_show', methods: ['GET'])]
    public function department(string $id): Response
    {
        return $this->item($this->apiView->department(
            $this->entityResolver->get(Department::class, $id, 'Отдел не найден.')
        ));
    }

    #[Route('/departments', name: 'api_admin_departments_create', methods: ['POST'])]
    public function createDepartment(Request $request): Response
    {
        $department = $this->referenceEntityService->createDepartment($this->requestData($request));

        $this->entityManager->persist($department);
        $this->auditLogger->log('created', $department, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->department($department));
        $this->entityManager->flush();

        return $this->item($this->apiView->department($department), 201);
    }

    #[Route('/departments/{id}', name: 'api_admin_departments_update', methods: ['PUT', 'PATCH'])]
    public function updateDepartment(string $id, Request $request): Response
    {
        /** @var Department $department */
        $department = $this->entityResolver->get(Department::class, $id, 'Отдел не найден.');
        $before = $this->apiView->department($department);

        $this->referenceEntityService->updateDepartment($department, $this->requestData($request));

        $this->auditLogger->log('updated', $department, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->department($department));
        $this->entityManager->flush();

        return $this->item($this->apiView->department($department));
    }

    #[Route('/departments/{id}', name: 'api_admin_departments_delete', methods: ['DELETE'])]
    public function deleteDepartment(string $id): Response
    {
        /** @var Department $department */
        $department = $this->entityResolver->get(Department::class, $id, 'Отдел не найден.');
        $before = $this->apiView->department($department);

        $this->referenceEntityService->deactivateDepartment($department);

        $this->auditLogger->log('deleted', $department, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->department($department));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/shift-types', name: 'api_admin_shift_types_index', methods: ['GET'])]
    public function shiftTypes(): Response
    {
        return $this->success(array_map(
            $this->apiView->shiftType(...),
            $this->shiftTypeRepository->findActiveOrderedByName(),
        ));
    }

    #[Route('/shift-types/{id}', name: 'api_admin_shift_types_show', methods: ['GET'])]
    public function shiftType(string $id): Response
    {
        return $this->item($this->apiView->shiftType(
            $this->entityResolver->get(ShiftType::class, $id, 'Тип смены не найден.')
        ));
    }

    #[Route('/shift-types', name: 'api_admin_shift_types_create', methods: ['POST'])]
    public function createShiftType(Request $request): Response
    {
        $shiftType = $this->referenceEntityService->createShiftType($this->requestData($request));

        $this->entityManager->persist($shiftType);
        $this->auditLogger->log('created', $shiftType, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->shiftType($shiftType));
        $this->entityManager->flush();

        return $this->item($this->apiView->shiftType($shiftType), 201);
    }

    #[Route('/shift-types/{id}', name: 'api_admin_shift_types_update', methods: ['PUT', 'PATCH'])]
    public function updateShiftType(string $id, Request $request): Response
    {
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(ShiftType::class, $id, 'Тип смены не найден.');
        $before = $this->apiView->shiftType($shiftType);

        $this->referenceEntityService->updateShiftType($shiftType, $this->requestData($request));

        $this->auditLogger->log('updated', $shiftType, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shiftType($shiftType));
        $this->entityManager->flush();

        return $this->item($this->apiView->shiftType($shiftType));
    }

    #[Route('/shift-types/{id}', name: 'api_admin_shift_types_delete', methods: ['DELETE'])]
    public function deleteShiftType(string $id): Response
    {
        /** @var ShiftType $shiftType */
        $shiftType = $this->entityResolver->get(ShiftType::class, $id, 'Тип смены не найден.');
        $before = $this->apiView->shiftType($shiftType);

        $this->referenceEntityService->deactivateShiftType($shiftType);

        $this->auditLogger->log('deleted', $shiftType, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shiftType($shiftType));
        $this->entityManager->flush();

        return $this->empty();
    }
}

