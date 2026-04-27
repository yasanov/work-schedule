<?php

namespace App\Service;

use App\Api\ApiException;
use App\Dto\ScheduleQueryDto;
use DateTimeImmutable;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ScheduleRequestService
{
    public function __construct(
        private readonly ApiInputService $apiInput,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function fromQuery(array $query): ScheduleQueryDto
    {
        $dto = new ScheduleQueryDto();
        $dto->dateFrom = is_string($query['dateFrom'] ?? null) ? $query['dateFrom'] : '';
        $dto->dateTo = is_string($query['dateTo'] ?? null) ? $query['dateTo'] : '';
        $dto->userId = $this->nullableString($query['userId'] ?? null);
        $dto->professionId = $this->nullableString($query['professionId'] ?? null);
        $dto->departmentId = $this->nullableString($query['departmentId'] ?? null);
        $dto->shiftTypeId = $this->nullableString($query['shiftTypeId'] ?? null);

        [$dto->page, $dto->perPage] = $this->apiInput->pagination($query);
        [$dto->sort, $dto->direction] = $this->apiInput->sort($query, ['startAt', 'endAt'], 'startAt');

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

        return $dto;
    }

    /** @return array{DateTimeImmutable, DateTimeImmutable} */
    public function dateRange(ScheduleQueryDto $query): array
    {
        $dateFrom = $this->apiInput->requiredDate($query->dateFrom, 'dateFrom');
        $dateTo = $this->apiInput->requiredDate($query->dateTo, 'dateTo')->setTime(23, 59, 59);
        if ($dateFrom > $dateTo) {
            throw new ApiException(400, '"dateFrom" не может быть больше "dateTo".');
        }

        return [$dateFrom, $dateTo];
    }

    public function toCsv(array $items): string
    {
        $rows = ["id,sourceType,startAt,endAt,shiftType,users,comment"];
        foreach ($items as $item) {
            $shiftTypeName = is_array($item['shiftType'] ?? null) ? (string) ($item['shiftType']['name'] ?? '') : '';
            $rows[] = sprintf(
                '"%s","%s","%s","%s","%s","%s","%s"',
                $item['id'],
                $item['sourceType'],
                $item['startAt'],
                $item['endAt'],
                str_replace('"', '""', $shiftTypeName),
                str_replace('"', '""', implode('; ', array_map(static fn (array $user): string => $user['fullName'], $item['users']))),
                str_replace('"', '""', (string) ($item['comment'] ?? '')),
            );
        }

        return implode("\n", $rows);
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

