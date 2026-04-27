<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class DirectoryBirthdaysQueryDto
{
    #[Assert\Choice(choices: ['birthday', 'fullName'])]
    public string $sort = 'birthday';

    #[Assert\Choice(choices: ['asc', 'desc'])]
    public string $direction = 'asc';

    public ?string $userId = null;
    public ?string $professionId = null;
    public ?string $departmentId = null;
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public function __construct(public int $page = 1, public int $perPage = 20)
    {
    }
}

