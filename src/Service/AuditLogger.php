<?php

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiViewService $apiViewService,
    ) {
    }

    public function log(string $action, object $entity, ?User $actor, ?array $before = null, ?array $after = null): void
    {
        $auditLog = new AuditLog($entity::class, $entity->getId()->toRfc4122(), $action);
        $auditLog
            ->setActor($actor)
            ->setBeforeData($before)
            ->setAfterData($after);

        $this->entityManager->persist($auditLog);
    }

    public function snapshot(object $entity): array
    {
        return $this->apiViewService->snapshot($entity);
    }
}
