<?php

namespace App\Entity;

use App\Entity\Traits\ActivableTrait;
use App\Entity\Traits\TimestampableTrait;
use App\Entity\Traits\UuidPrimaryKeyTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'profession')]
class Profession
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    #[ORM\Column(length: 255, unique: true)]
    private string $name;

    /** @var Collection<int, User> */
    #[ORM\OneToMany(mappedBy: 'profession', targetEntity: User::class)]
    private Collection $users;

    public function __construct(string $name)
    {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->name = $name;
        $this->users = new ArrayCollection();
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

    /** @return Collection<int, User> */
    public function getUsers(): Collection
    {
        return $this->users;
    }
}
