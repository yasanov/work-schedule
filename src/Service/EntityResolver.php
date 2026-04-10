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

        $users = [];
        foreach ($userIds as $userId) {
            $user = $this->entityManager->getRepository(User::class)->find($userId);
            if (!$user instanceof User) {
                throw new ApiException(404, sprintf('Пользователь "%s" не найден.', $userId));
            }

            $users[] = $user;
        }

        return $users;
    }
}
