<?php

namespace App\Tests\Functional\Api;

use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\Vacation;
use App\Tests\Support\ApiWebTestCase;

final class ScheduleApiTest extends ApiWebTestCase
{
    public function testScheduleRequiresDateRange(): void
    {
        $this->client->request('GET', '/api/schedule');

        self::assertResponseStatusCodeSame(400);
    }

    public function testScheduleMergesSingleAndRecurringAndAppliesExdatesAndVacations(): void
    {
        $single = new Shift(
            $this->defaultShiftType,
            new \DateTimeImmutable('2026-04-10T09:00:00+00:00'),
            new \DateTimeImmutable('2026-04-10T17:00:00+00:00'),
        );
        $single->addUser($this->regularUser);

        $recurring = new RecurringShift(
            $this->defaultShiftType,
            new \DateTimeImmutable('09:00:00'),
            new \DateTimeImmutable('17:00:00'),
            'FREQ=DAILY;COUNT=3',
            'UTC',
        );
        $recurring->addUser($this->secondUser);
        $recurring->setExDates(['2026-04-11T09:00:00+00:00']);

        $vacation = new Vacation(
            new \DateTimeImmutable('2026-04-12'),
            new \DateTimeImmutable('2026-04-12'),
        );
        $vacation->addUser($this->secondUser);

        $this->entityManager->persist($single);
        $this->entityManager->persist($recurring);
        $this->entityManager->persist($vacation);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/schedule?dateFrom=2026-04-10&dateTo=2026-04-12');
        self::assertResponseIsSuccessful();

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $data = $payload['data'] ?? [];

        $sourceTypes = array_count_values(array_map(static fn (array $item): string => (string) $item['sourceType'], $data));
        self::assertSame(1, $sourceTypes['single'] ?? 0, 'Ожидается одна разовая смена.');
        self::assertSame(1, $sourceTypes['recurring'] ?? 0, 'Ожидается одно recurring-вхождение (второе EXDATE, третье перекрыто отпуском).');
        self::assertSame(1, $sourceTypes['vacation'] ?? 0, 'Ожидается один элемент отпуска.');
    }
}
