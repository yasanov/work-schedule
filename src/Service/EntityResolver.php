<?php

namespace App\Service;

use App\Api\ApiException;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class EntityResolver
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function get(string $entityClass, string $id, string $message = 'Сущность не найдена.'): object
    {
        $entity = $this->entityManager->getRepository($entityClass)->find($id);
        if (null === $entity) {
            throw new ApiException(404, $message);
        }

        return $entity;
    }

    /** @return list<User> */
    public function users(array $userIds): array
    {
        if ([] === $userIds) {
            throw new ApiException(400, 'Нужно передать хотя бы одного пользователя.');
        }

        $loadedUsers = $this->entityManager->getRepository(User::class)->findBy(['id' => array_values(array_unique($userIds))]);
        $usersById = [];
        foreach ($loadedUsers as $user) {
            $usersById[$user->getId()->toRfc4122()] = $user;
        }

        $users = [];
        foreach ($userIds as $userId) {
            $user = $usersById[$userId] ?? null;
            if (null === $user) {
                throw new ApiException(404, sprintf('Пользователь "%s" не найден.', $userId));
            }
            $users[] = $user;
        }

        return $users;
    }
}
