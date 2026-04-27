<?php

namespace App\Service;

use App\Api\ApiException;
use App\Dto\DirectoryBirthdaysQueryDto;
use App\Dto\DirectoryUsersQueryDto;
use App\Dto\DirectoryVacationsQueryDto;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class DirectoryQueryFactory
{
    public function __construct(
        private readonly ApiInputService $apiInput,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function users(array $query): DirectoryUsersQueryDto
    {
        $dto = new DirectoryUsersQueryDto();
        [$dto->page, $dto->perPage] = $this->apiInput->pagination($query);
        [$dto->sort, $dto->direction] = $this->apiInput->sort($query, ['fullName', 'birthday'], 'fullName');
        $dto->professionId = $this->nullableString($query['professionId'] ?? null);
        $dto->departmentId = $this->nullableString($query['departmentId'] ?? null);
        $dto->search = $this->nullableString($query['search'] ?? null);

        $this->assertValid($dto);

        return $dto;
    }

    public function birthdays(array $query): DirectoryBirthdaysQueryDto
    {
        $dto = new DirectoryBirthdaysQueryDto();
        [$dto->page, $dto->perPage] = $this->apiInput->pagination($query);
        [$dto->sort, $dto->direction] = $this->apiInput->sort($query, ['birthday', 'fullName'], 'birthday');
        $dto->userId = $this->nullableString($query['userId'] ?? null);
        $dto->professionId = $this->nullableString($query['professionId'] ?? null);
        $dto->departmentId = $this->nullableString($query['departmentId'] ?? null);
        $dto->dateFrom = $this->nullableString($query['dateFrom'] ?? null);
        $dto->dateTo = $this->nullableString($query['dateTo'] ?? null);

        $this->assertValid($dto);

        return $dto;
    }

    public function vacations(array $query): DirectoryVacationsQueryDto
    {
        $dto = new DirectoryVacationsQueryDto();
        [$dto->page, $dto->perPage] = $this->apiInput->pagination($query);
        [$dto->sort, $dto->direction] = $this->apiInput->sort($query, ['startDate', 'endDate'], 'startDate');
        $dto->userId = $this->nullableString($query['userId'] ?? null);
        $dto->professionId = $this->nullableString($query['professionId'] ?? null);
        $dto->departmentId = $this->nullableString($query['departmentId'] ?? null);
        $dto->dateFrom = $this->nullableString($query['dateFrom'] ?? null);
        $dto->dateTo = $this->nullableString($query['dateTo'] ?? null);

        $this->assertValid($dto);

        return $dto;
    }

    private function assertValid(object $dto): void
    {
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            $details = [];
            foreach ($errors as $error) {
                if (!$error instanceof ConstraintViolationInterface) {
                    continue;
                }
                $details[] = [
                    'field' => (string) $error->getPropertyPath(),
                    'message' => (string) $error->getMessage(),
                ];
            }

            throw new ApiException(400, 'Некорректные query-параметры.', $details);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return '' === $value ? null : $value;
    }
}

