<?php

namespace App\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait ActivableTrait
{
    #[ORM\Column]
    private bool $isActive = true;

    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        if (method_exists($this, 'touch')) {
            $this->touch();
        }

        return $this;
    }

    public function activate(): static
    {
        return $this->setIsActive(true);
    }

    public function deactivate(): static
    {
        return $this->setIsActive(false);
    }
}
