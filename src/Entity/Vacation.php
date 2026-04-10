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
#[ORM\Table(name: 'vacation')]
class Vacation
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'vacations')]
    #[ORM\JoinTable(name: 'vacation_user')]
    private Collection $users;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $startDate;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $endDate;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $exDates = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function __construct(DateTimeImmutable $startDate, DateTimeImmutable $endDate)
    {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->startDate = $startDate;
        $this->endDate = $endDate;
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

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(DateTimeImmutable $startDate): static
    {
        $this->startDate = $startDate;
        $this->touch();

        return $this;
    }

    public function getEndDate(): DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(DateTimeImmutable $endDate): static
    {
        $this->endDate = $endDate;
        $this->touch();

        return $this;
    }

    /** @return list<string> */
    public function getExDates(): array
    {
        return $this->exDates;
    }

    /** @param list<string> $exDates */
    public function setExDates(array $exDates): static
    {
        $this->exDates = array_values($exDates);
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
