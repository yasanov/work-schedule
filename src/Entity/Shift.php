<?php

namespace App\Entity;

use App\Entity\Traits\ActivableTrait;
use App\Entity\Traits\TimestampableTrait;
use App\Entity\Traits\UuidPrimaryKeyTrait;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'shift')]
class Shift
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'shifts')]
    #[ORM\JoinTable(name: 'shift_user')]
    private Collection $users;

    #[ORM\ManyToOne(targetEntity: ShiftType::class, inversedBy: 'shifts')]
    #[ORM\JoinColumn(nullable: false)]
    private ShiftType $shiftType;

    #[ORM\Column]
    private DateTimeImmutable $startAt;

    #[ORM\Column]
    private DateTimeImmutable $endAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function __construct(ShiftType $shiftType, DateTimeImmutable $startAt, DateTimeImmutable $endAt)
    {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->shiftType = $shiftType;
        $this->startAt = $startAt;
        $this->endAt = $endAt;
        $this->users = new ArrayCollection();
    }

    /** @return Collection<int, User> */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $this->touch();
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            $this->touch();
        }

        return $this;
    }

    public function getShiftType(): ShiftType
    {
        return $this->shiftType;
    }

    public function setShiftType(ShiftType $shiftType): static
    {
        $this->shiftType = $shiftType;
        $this->touch();

        return $this;
    }

    public function getStartAt(): DateTimeImmutable
    {
        return $this->startAt;
    }

    public function setStartAt(DateTimeImmutable $startAt): static
    {
        $this->startAt = $startAt;
        $this->touch();

        return $this;
    }

    public function getEndAt(): DateTimeImmutable
    {
        return $this->endAt;
    }

    public function setEndAt(DateTimeImmutable $endAt): static
    {
        $this->endAt = $endAt;
        $this->touch();

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;
        $this->touch();

        return $this;
    }
}
