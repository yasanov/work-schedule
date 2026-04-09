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
#[ORM\Table(name: 'recurring_shift')]
class RecurringShift
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'recurringShifts')]
    #[ORM\JoinTable(name: 'recurring_shift_user')]
    private Collection $users;

    #[ORM\ManyToOne(targetEntity: ShiftType::class, inversedBy: 'recurringShifts')]
    #[ORM\JoinColumn(nullable: false)]
    private ShiftType $shiftType;

    #[ORM\Column(type: 'time_immutable')]
    private DateTimeImmutable $startTime;

    #[ORM\Column(type: 'time_immutable')]
    private DateTimeImmutable $endTime;

    #[ORM\Column(length: 64)]
    private string $timezone = 'UTC';

    #[ORM\Column(type: 'text')]
    private string $rrule;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $exDates = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function __construct(
        ShiftType $shiftType,
        DateTimeImmutable $startTime,
        DateTimeImmutable $endTime,
        string $rrule,
        string $timezone = 'UTC',
    ) {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->shiftType = $shiftType;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->rrule = $rrule;
        $this->timezone = $timezone;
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
}
