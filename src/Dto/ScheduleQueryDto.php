<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ScheduleQueryDto
{
    #[Assert\NotBlank]
    public string $dateFrom = '';

    #[Assert\NotBlank]
    public string $dateTo = '';

    #[Assert\Choice(choices: ['startAt', 'endAt'])]
    public string $sort = 'startAt';

    #[Assert\Choice(choices: ['asc', 'desc'])]
    public string $direction = 'asc';

    public ?string $userId = null;
    public ?string $professionId = null;
    public ?string $departmentId = null;
    public ?string $shiftTypeId = null;

    public function __construct(public int $page = 1, public int $perPage = 20)
    {
    }

    public function filters(): array
    {
        return array_filter([
            'userId' => $this->userId,
            'professionId' => $this->professionId,
            'departmentId' => $this->departmentId,
            'shiftTypeId' => $this->shiftTypeId,
        ]);
    }
}

