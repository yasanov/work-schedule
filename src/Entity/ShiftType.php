<?php

namespace App\Entity;

use App\Entity\Traits\ActivableTrait;
use App\Entity\Traits\TimestampableTrait;
use App\Entity\Traits\UuidPrimaryKeyTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'shift_type')]
class ShiftType
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    #[ORM\Column(length: 255, unique: true)]
    private string $name;

    #[ORM\Column]
    private int $durationMinutes;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $color = null;

    /** @var Collection<int, Shift> */
    #[ORM\OneToMany(mappedBy: 'shiftType', targetEntity: Shift::class)]
    private Collection $shifts;

    /** @var Collection<int, RecurringShift> */
    #[ORM\OneToMany(mappedBy: 'shiftType', targetEntity: RecurringShift::class)]
    private Collection $recurringShifts;

    public function __construct(string $name, int $durationMinutes)
    {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->name = $name;
        $this->durationMinutes = $durationMinutes;
        $this->shifts = new ArrayCollection();
        $this->recurringShifts = new ArrayCollection();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        $this->touch();

        return $this;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function setDurationMinutes(int $durationMinutes): static
    {
        $this->durationMinutes = $durationMinutes;
        $this->touch();

        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): static
    {
        $this->color = $color;
        $this->touch();

        return $this;
    }
}
