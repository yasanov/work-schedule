<?php

namespace App\Controller\Api\Admin;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Service\ApiInputService;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Controller\Api\BaseApiController;

#[Route('/api/admin')]
final class ReferenceController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiInputService $apiInput,
        private readonly ApiViewService $apiView,
        private readonly EntityResolver $entityResolver,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('/professions', name: 'api_admin_professions_index', methods: ['GET'])]
    public function professions(): Response
    {
        return $this->success(array_map(
            $this->apiView->profession(...),
            $this->entityManager->getRepository(Profession::class)->findBy(['isActive' => true], ['name' => 'ASC']),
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
        $data = $this->requestData($request);
        $profession = new Profession($this->apiInput->requiredString($data['name'] ?? null, 'name'));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $profession->deactivate();
        }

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
        $data = $this->requestData($request);

        if (array_key_exists('name', $data)) {
            $profession->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $profession->activate() : $profession->deactivate();
        }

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
        $profession->deactivate();
        $this->auditLogger->log('deleted', $profession, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->profession($profession));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/departments', name: 'api_admin_departments_index', methods: ['GET'])]
    public function departments(): Response
    {
        return $this->success(array_map(
            $this->apiView->department(...),
            $this->entityManager->getRepository(Department::class)->findBy(['isActive' => true], ['name' => 'ASC']),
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
        $data = $this->requestData($request);
        $department = new Department($this->apiInput->requiredString($data['name'] ?? null, 'name'));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $department->deactivate();
        }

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
        $data = $this->requestData($request);

        if (array_key_exists('name', $data)) {
            $department->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $department->activate() : $department->deactivate();
        }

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
        $department->deactivate();
        $this->auditLogger->log('deleted', $department, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->department($department));
        $this->entityManager->flush();

        return $this->empty();
    }

    #[Route('/shift-types', name: 'api_admin_shift_types_index', methods: ['GET'])]
    public function shiftTypes(): Response
    {
        return $this->success(array_map(
            $this->apiView->shiftType(...),
            $this->entityManager->getRepository(ShiftType::class)->findBy(['isActive' => true], ['name' => 'ASC']),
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
        $data = $this->requestData($request);
        $shiftType = new ShiftType(
            $this->apiInput->requiredString($data['name'] ?? null, 'name'),
            $this->apiInput->int($data['durationMinutes'] ?? null, 'durationMinutes'),
        );
        $shiftType->setColor($this->apiInput->optionalString($data['color'] ?? null));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $shiftType->deactivate();
        }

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
        $data = $this->requestData($request);

        if (array_key_exists('name', $data)) {
            $shiftType->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('durationMinutes', $data)) {
            $shiftType->setDurationMinutes($this->apiInput->int($data['durationMinutes'], 'durationMinutes'));
        }

        if (array_key_exists('color', $data)) {
            $shiftType->setColor($this->apiInput->optionalString($data['color']));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $shiftType->activate() : $shiftType->deactivate();
        }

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
        $shiftType->deactivate();
        $this->auditLogger->log('deleted', $shiftType, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->shiftType($shiftType));
        $this->entityManager->flush();

        return $this->empty();
    }
}
