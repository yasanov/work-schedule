<?php

namespace App\Entity;

use App\Entity\Traits\ActivableTrait;
use App\Entity\Traits\TimestampableTrait;
use App\Entity\Traits\UuidPrimaryKeyTrait;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use ActivableTrait;
    use TimestampableTrait;
    use UuidPrimaryKeyTrait;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private string $password;

    #[ORM\Column(length: 255)]
    private string $fullName;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $birthday = null;

    #[ORM\ManyToOne(targetEntity: Profession::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    private Profession $profession;

    #[ORM\ManyToOne(targetEntity: Department::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    private Department $department;

    /** @var Collection<int, Shift> */
    #[ORM\ManyToMany(mappedBy: 'users', targetEntity: Shift::class)]
    private Collection $shifts;

    /** @var Collection<int, RecurringShift> */
    #[ORM\ManyToMany(mappedBy: 'users', targetEntity: RecurringShift::class)]
    private Collection $recurringShifts;

    /** @var Collection<int, Vacation> */
    #[ORM\ManyToMany(mappedBy: 'users', targetEntity: Vacation::class)]
    private Collection $vacations;

    public function __construct(
        string $email,
        string $fullName,
        Profession $profession,
        Department $department,
    ) {
        $this->initializeId();
        $this->initializeTimestamps();
        $this->email = mb_strtolower($email);
        $this->fullName = $fullName;
        $this->profession = $profession;
        $this->department = $department;
        $this->shifts = new ArrayCollection();
        $this->recurringShifts = new ArrayCollection();
        $this->vacations = new ArrayCollection();
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower($email);
        $this->touch();

        return $this;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = array_values(array_unique($roles));
        $this->touch();

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        $this->touch();

        return $this;
    }

    public function eraseCredentials(): void
    {
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): static
    {
        $this->fullName = $fullName;
        $this->touch();

        return $this;
    }

    public function getBirthday(): ?DateTimeImmutable
    {
        return $this->birthday;
    }

    public function setBirthday(?DateTimeInterface $birthday): static
    {
        $this->birthday = $birthday instanceof DateTimeImmutable || null === $birthday
            ? $birthday
            : DateTimeImmutable::createFromMutable($birthday);
        $this->touch();

        return $this;
    }

    public function getProfession(): Profession
    {
        return $this->profession;
    }

    public function setProfession(Profession $profession): static
    {
        $this->profession = $profession;
        $this->touch();

        return $this;
    }

    public function getDepartment(): Department
    {
        return $this->department;
    }

    public function setDepartment(Department $department): static
    {
        $this->department = $department;
        $this->touch();

        return $this;
    }
}
