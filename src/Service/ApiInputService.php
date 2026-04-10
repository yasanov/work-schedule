<?php

namespace App\Service;

use App\Api\ApiException;
use DateTimeImmutable;
use Doctrine\ORM\QueryBuilder;

final class ApiInputService
{
    public function requiredDateTime(string $value, string $field): DateTimeImmutable
    {
        return $this->parseDateTime($value, $field);
    }

    public function optionalDateTime(mixed $value, string $field): ?DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return $this->parseDateTime((string) $value, $field);
    }

    public function requiredDate(string $value, string $field): DateTimeImmutable
    {
        return $this->parseDate($value, $field);
    }

    public function optionalDate(mixed $value, string $field): ?DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return $this->parseDate((string) $value, $field);
    }

    public function requiredString(mixed $value, string $field): string
    {
        if (!is_string($value) || '' === trim($value)) {
            throw new ApiException(400, sprintf('Поле "%s" обязательно.', $field));
        }

        return trim($value);
    }

    public function optionalString(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if (!is_string($value)) {
            throw new ApiException(400, 'Ожидалась строка.');
        }

        $value = trim($value);

        return '' === $value ? null : $value;
    }

    /** @return list<string> */
    public function requiredStringList(mixed $value, string $field): array
    {
        if (!is_array($value) || [] === $value) {
            throw new ApiException(400, sprintf('Поле "%s" должно содержать непустой массив.', $field));
        }

        $result = [];
        foreach ($value as $item) {
            if (!is_string($item) || '' === trim($item)) {
                throw new ApiException(400, sprintf('Поле "%s" должно содержать только строки.', $field));
            }

            $result[] = trim($item);
        }

        return array_values(array_unique($result));
    }

    public function bool(mixed $value, bool $default = true): bool
    {
        if (null === $value) {
            return $default;
        }

        $result = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if (null === $result) {
            throw new ApiException(400, 'Ожидалось булево значение.');
        }

        return $result;
    }

    public function int(mixed $value, string $field): int
    {
        if (!is_int($value) && !is_string($value)) {
            throw new ApiException(400, sprintf('Поле "%s" должно быть числом.', $field));
        }

        if (!is_numeric((string) $value)) {
            throw new ApiException(400, sprintf('Поле "%s" должно быть числом.', $field));
        }

        return (int) $value;
    }

    public function pagination(array $query): array
    {
        $page = isset($query['page']) ? max(1, (int) $query['page']) : 1;
        $perPage = isset($query['perPage']) ? min(100, max(1, (int) $query['perPage'])) : 20;

        return [$page, $perPage];
    }

    public function sort(array $query, array $allowed, string $defaultField, string $defaultDirection = 'asc'): array
    {
        $field = isset($query['sort']) && in_array($query['sort'], $allowed, true) ? $query['sort'] : $defaultField;
        $direction = strtolower((string) ($query['direction'] ?? $defaultDirection));
        $direction = in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection;

        return [$field, $direction];
    }

    public function paginate(array $items, int $page, int $perPage): array
    {
        $total = count($items);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => array_values(array_slice($items, $offset, $perPage)),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'pages' => (int) ceil($total / $perPage),
            ],
        ];
    }

    private function parseDateTime(string $value, string $field): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable $exception) {
            throw new ApiException(400, sprintf('Поле "%s" должно быть датой-временем в ISO 8601.', $field));
        }
    }

    private function parseDate(string $value, string $field): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new ApiException(400, sprintf('Поле "%s" должно быть датой в формате YYYY-MM-DD.', $field));
        }

        return $date->setTime(0, 0, 0);
    }
}
