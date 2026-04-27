<?php

namespace App\Controller\Api\Admin;

use App\Controller\Api\BaseApiController;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AdminUserService;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin/users')]
final class UserController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityResolver $entityResolver,
        private readonly ApiViewService $apiView,
        private readonly AuditLogger $auditLogger,
        private readonly AdminUserService $adminUserService,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route('', name: 'api_admin_users_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->success(array_map(
            $this->apiView->user(...),
            $this->userRepository->findActiveOrderedByFullName(),
        ));
    }

    #[Route('/{id}', name: 'api_admin_users_show', methods: ['GET'])]
    public function show(string $id): Response
    {
        return $this->item($this->apiView->user(
            $this->entityResolver->get(User::class, $id, 'Пользователь не найден.')
        ));
    }

    #[Route('', name: 'api_admin_users_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        $user = $this->adminUserService->create($this->requestData($request));

        $this->entityManager->persist($user);
        $this->auditLogger->log('created', $user, $this->getUser() instanceof User ? $this->getUser() : null, null, $this->apiView->user($user));
        $this->entityManager->flush();

        return $this->item($this->apiView->user($user), 201);
    }

    #[Route('/{id}', name: 'api_admin_users_update', methods: ['PUT', 'PATCH'])]
    public function update(string $id, Request $request): Response
    {
        /** @var User $user */
        $user = $this->entityResolver->get(User::class, $id, 'Пользователь не найден.');
        $before = $this->apiView->user($user);

        $this->adminUserService->update($user, $this->requestData($request));

        $this->auditLogger->log('updated', $user, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->user($user));
        $this->entityManager->flush();

        return $this->item($this->apiView->user($user));
    }

    #[Route('/{id}', name: 'api_admin_users_delete', methods: ['DELETE'])]
    public function delete(string $id): Response
    {
        /** @var User $user */
        $user = $this->entityResolver->get(User::class, $id, 'Пользователь не найден.');
        $before = $this->apiView->user($user);

        $this->adminUserService->deactivate($user);

        $this->auditLogger->log('deleted', $user, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->user($user));
        $this->entityManager->flush();

        return $this->empty();
    }
}

