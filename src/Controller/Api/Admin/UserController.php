<?php

namespace App\Controller\Api\Admin;

use App\Api\ApiException;
use App\Controller\Api\BaseApiController;
use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ApiInputService;
use App\Service\ApiViewService;
use App\Service\AuditLogger;
use App\Service\EntityResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin/users')]
final class UserController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityResolver $entityResolver,
        private readonly ApiInputService $apiInput,
        private readonly ApiViewService $apiView,
        private readonly AuditLogger $auditLogger,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route('', name: 'api_admin_users_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->success(array_map(
            $this->apiView->user(...),
            $this->entityManager->getRepository(User::class)->findBy(['isActive' => true], ['fullName' => 'ASC']),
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
        $data = $this->requestData($request);
        /** @var Profession $profession */
        $profession = $this->entityResolver->get(Profession::class, $this->apiInput->requiredString($data['professionId'] ?? null, 'professionId'), 'Профессия не найдена.');
        /** @var Department $department */
        $department = $this->entityResolver->get(Department::class, $this->apiInput->requiredString($data['departmentId'] ?? null, 'departmentId'), 'Отдел не найден.');

        $email = $this->apiInput->requiredString($data['email'] ?? null, 'email');
        $this->assertEmailIsUnique($email);

        $user = new User(
            $email,
            $this->apiInput->requiredString($data['fullName'] ?? null, 'fullName'),
            $profession,
            $department,
        );

        $user->setPassword($this->passwordHasher->hashPassword(
            $user,
            $this->apiInput->requiredString($data['password'] ?? null, 'password'),
        ));
        $user->setRoles($this->normalizeRoles($data['roles'] ?? ['ROLE_USER']));
        $user->setBirthday($this->apiInput->optionalDate($data['birthday'] ?? null, 'birthday'));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $user->deactivate();
        }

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
        $data = $this->requestData($request);

        if (array_key_exists('email', $data)) {
            $email = $this->apiInput->requiredString($data['email'], 'email');
            $this->assertEmailIsUnique($email, $user);
            $user->setEmail($email);
        }

        if (array_key_exists('fullName', $data)) {
            $user->setFullName($this->apiInput->requiredString($data['fullName'], 'fullName'));
        }

        if (array_key_exists('birthday', $data)) {
            $user->setBirthday($this->apiInput->optionalDate($data['birthday'], 'birthday'));
        }

        if (array_key_exists('password', $data) && null !== $this->apiInput->optionalString($data['password'])) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $this->apiInput->requiredString($data['password'], 'password')));
        }

        if (array_key_exists('roles', $data)) {
            $user->setRoles($this->normalizeRoles($data['roles']));
        }

        if (array_key_exists('professionId', $data)) {
            $user->setProfession($this->entityResolver->get(Profession::class, $this->apiInput->requiredString($data['professionId'], 'professionId'), 'Профессия не найдена.'));
        }

        if (array_key_exists('departmentId', $data)) {
            $user->setDepartment($this->entityResolver->get(Department::class, $this->apiInput->requiredString($data['departmentId'], 'departmentId'), 'Отдел не найден.'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $user->activate() : $user->deactivate();
        }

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
        $user->deactivate();
        $this->auditLogger->log('deleted', $user, $this->getUser() instanceof User ? $this->getUser() : null, $before, $this->apiView->user($user));
        $this->entityManager->flush();

        return $this->empty();
    }

    /** @param mixed $roles */
    private function normalizeRoles(mixed $roles): array
    {
        if (!is_array($roles)) {
            throw new ApiException(400, 'Поле "roles" должно быть массивом.');
        }

        $allowed = ['ROLE_USER', 'ROLE_ADMIN'];
        $result = array_values(array_unique(array_filter($roles, static fn (mixed $role): bool => is_string($role) && in_array($role, $allowed, true))));

        return [] === $result ? ['ROLE_USER'] : $result;
    }

    private function assertEmailIsUnique(string $email, ?User $currentUser = null): void
    {
        $existingUser = $this->userRepository->findOneByNormalizedEmail($email);
        if (null === $existingUser) {
            return;
        }

        if (null !== $currentUser && $existingUser->getId()->equals($currentUser->getId())) {
            return;
        }

        throw new ApiException(409, 'Пользователь с таким email уже существует.');
    }
}
