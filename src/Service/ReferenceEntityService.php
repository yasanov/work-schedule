<?php

namespace App\Service;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\ShiftType;

final class ReferenceEntityService
{
    public function __construct(private readonly ApiInputService $apiInput)
    {
    }

    public function createProfession(array $data): Profession
    {
        $profession = new Profession($this->apiInput->requiredString($data['name'] ?? null, 'name'));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $profession->deactivate();
        }

        return $profession;
    }

    public function updateProfession(Profession $profession, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $profession->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $profession->activate() : $profession->deactivate();
        }
    }

    public function deactivateProfession(Profession $profession): void
    {
        $profession->deactivate();
    }

    public function createDepartment(array $data): Department
    {
        $department = new Department($this->apiInput->requiredString($data['name'] ?? null, 'name'));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $department->deactivate();
        }

        return $department;
    }

    public function updateDepartment(Department $department, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $department->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $department->activate() : $department->deactivate();
        }
    }

    public function deactivateDepartment(Department $department): void
    {
        $department->deactivate();
    }

    public function createShiftType(array $data): ShiftType
    {
        $shiftType = new ShiftType(
            $this->apiInput->requiredString($data['name'] ?? null, 'name'),
            $this->apiInput->int($data['durationMinutes'] ?? null, 'durationMinutes'),
        );
        $shiftType->setColor($this->apiInput->optionalString($data['color'] ?? null));
        if (array_key_exists('isActive', $data) && !$this->apiInput->bool($data['isActive'])) {
            $shiftType->deactivate();
        }

        return $shiftType;
    }

    public function updateShiftType(ShiftType $shiftType, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $shiftType->setName($this->apiInput->requiredString($data['name'], 'name'));
        }

        if (array_key_exists('durationMinutes', $data)) {
            $shiftType->setDurationMinutes($this->apiInput->int($data['durationMinutes'], 'durationMinutes'));
        }

        if (array_key_exists('color', $data)) {
            $shiftType->setColor($this->apiInput->optionalString($data['color']));
        }

        if (array_key_exists('isActive', $data)) {
            $this->apiInput->bool($data['isActive']) ? $shiftType->activate() : $shiftType->deactivate();
        }
    }

    public function deactivateShiftType(ShiftType $shiftType): void
    {
        $shiftType->deactivate();
    }
}
