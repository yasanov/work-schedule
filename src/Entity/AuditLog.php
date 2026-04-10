<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Entity\Traits\UuidPrimaryKeyTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'audit_log')]
class AuditLog
{
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    #[ORM\Column(length: 128)]
    private string $entityType;

    #[ORM\Column(type: 'uuid')]
    private string $entityId;

    #[ORM\Column(length: 64)]
    private string $action;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $actor = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $beforeData = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $afterData = null;

    public function __construct(string $entityType, string $entityId, string $action)
    {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->action = $action;
    }

    public function setActor(?User $actor): static
    {
        $this->actor = $actor;

        return $this;
    }

    public function setBeforeData(?array $beforeData): static
    {
        $this->beforeData = $beforeData;

        return $this;
    }

    public function setAfterData(?array $afterData): static
    {
        $this->afterData = $afterData;

        return $this;
    }
}
