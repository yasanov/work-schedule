<?php

namespace App\Service;

use App\Api\ApiException;
use DateTimeImmutable;

final class ScheduleRequestService
{
    public function __construct(private readonly ApiInputService $apiInput)
    {
    }

    /** @return array{DateTimeImmutable, DateTimeImmutable} */
    public function dateRange(array $query): array
    {
        $dateFromRaw = $query['dateFrom'] ?? null;
        $dateToRaw = $query['dateTo'] ?? null;
        if (!is_string($dateFromRaw) || !is_string($dateToRaw) || '' === trim($dateFromRaw) || '' === trim($dateToRaw)) {
            throw new ApiException(400, 'РџР°СЂР°РјРµС‚СЂС‹ "dateFrom" Рё "dateTo" РѕР±СЏР·Р°С‚РµР»СЊРЅС‹.');
        }

        $dateFrom = $this->apiInput->requiredDate($dateFromRaw, 'dateFrom');
        $dateTo = $this->apiInput->requiredDate($dateToRaw, 'dateTo')->setTime(23, 59, 59);
        if ($dateFrom > $dateTo) {
            throw new ApiException(400, '"dateFrom" РЅРµ РјРѕР¶РµС‚ Р±С‹С‚СЊ Р±РѕР»СЊС€Рµ "dateTo".');
        }

        return [$dateFrom, $dateTo];
    }

    public function filters(array $query): array
    {
        return array_filter([
            'userId' => $query['userId'] ?? null,
            'professionId' => $query['professionId'] ?? null,
            'departmentId' => $query['departmentId'] ?? null,
            'shiftTypeId' => $query['shiftTypeId'] ?? null,
        ]);
    }

    /** @return array{int, int, string, string} */
    public function pagingAndSort(array $query): array
    {
        [$page, $perPage] = $this->apiInput->pagination($query);
        [$sort, $direction] = $this->apiInput->sort($query, ['startAt', 'endAt'], 'startAt');

        return [$page, $perPage, $sort, $direction];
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
}
