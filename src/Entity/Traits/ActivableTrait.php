<?php

namespace App\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait ActivableTrait
{
    #[ORM\Column]
    private bool $isActive = true;

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function activate(): static
    {
        $this->isActive = true;

        return $this;
    }

    public function deactivate(): static
    {
        $this->isActive = false;

        return $this;
    }
}
