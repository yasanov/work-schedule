<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class DirectoryUsersQueryDto
{
    #[Assert\Choice(choices: ['fullName', 'birthday'])]
    public string $sort = 'fullName';

    #[Assert\Choice(choices: ['asc', 'desc'])]
    public string $direction = 'asc';

    public ?string $professionId = null;
    public ?string $departmentId = null;
    public ?string $search = null;

    public function __construct(public int $page = 1, public int $perPage = 20)
    {
    }
}

