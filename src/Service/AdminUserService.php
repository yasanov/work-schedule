<?php

namespace App\Service;

use App\Api\ApiException;
use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminUserService
{
    public function __construct(
        private readonly EntityResolver $entityResolver,
        private readonly ApiInputService $apiInput,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
    ) {
    }

    public function create(array $data): User
    {
        /** @var Profession $profession */
        $profession = $this->entityResolver->get(Profession::class, $this->apiInput->requiredString($data['professionId'] ?? null, 'professionId'), 'РџСЂРѕС„РµСЃСЃРёСЏ РЅРµ РЅР°Р№РґРµРЅР°.');
        /** @var Department $department */
        $department = $this->entityResolver->get(Department::class, $this->apiInput->requiredString($data['departmentId'] ?? null, 'departmentId'), 'РћС‚РґРµР» РЅРµ РЅР°Р№РґРµРЅ.');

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

        return $user;
    }

    public function update(User $user, array $data): void
    {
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
            $user->setProfession($this->entityResolver->get(Profession::class, $this->apiInput->requiredString($data['professionId'], 'professionId'), 'РџСЂРѕС„РµСЃСЃРёСЏ РЅРµ РЅР°Р№РґРµРЅР°.'));
        }

        if (array_key_exists('departmentId', $data)) {
            $user->setDepartment($this->entityResolver->get(Department::class, $this->apiInput->requiredString($data['departmentId'], 'departmentId'), 'РћС‚РґРµР» РЅРµ РЅР°Р№РґРµРЅ.'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $user->activate() : $user->deactivate();
        }
    }

    public function deactivate(User $user): void
    {
        $user->deactivate();
    }

    /** @param mixed $roles */
    private function normalizeRoles(mixed $roles): array
    {
        if (!is_array($roles)) {
            throw new ApiException(400, 'РџРѕР»Рµ "roles" РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РјР°СЃСЃРёРІРѕРј.');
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

        throw new ApiException(409, 'РџРѕР»СЊР·РѕРІР°С‚РµР»СЊ СЃ С‚Р°РєРёРј email СѓР¶Рµ СЃСѓС‰РµСЃС‚РІСѓРµС‚.');
    }
}
