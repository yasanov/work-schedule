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
            "DTSTART:20260410T000000Z\nRRULE:FREQ=DAILY;COUNT=3",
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
        self::assertSame(1, $sourceTypes['single'] ?? 0);
        self::assertSame(1, $sourceTypes['recurring'] ?? 0);
        self::assertSame(1, $sourceTypes['vacation'] ?? 0);
    }

    public function testScheduleKeepsShiftForUsersWhoAreNotOnVacation(): void
    {
        $shift = new Shift(
            $this->defaultShiftType,
            new \DateTimeImmutable('2026-04-10T09:00:00+00:00'),
            new \DateTimeImmutable('2026-04-10T17:00:00+00:00'),
        );
        $shift->addUser($this->regularUser);
        $shift->addUser($this->secondUser);

        $vacation = new Vacation(
            new \DateTimeImmutable('2026-04-10'),
            new \DateTimeImmutable('2026-04-10'),
        );
        $vacation->addUser($this->secondUser);

        $this->entityManager->persist($shift);
        $this->entityManager->persist($vacation);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/schedule?dateFrom=2026-04-10&dateTo=2026-04-10');
        self::assertResponseIsSuccessful();

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $items = $payload['data'] ?? [];
        $shiftItem = array_values(array_filter($items, static fn (array $item): bool => 'single' === ($item['sourceType'] ?? null)))[0] ?? null;

        self::assertIsArray($shiftItem);
        self::assertCount(1, $shiftItem['users']);
        self::assertSame($this->regularUser->getId()->toRfc4122(), $shiftItem['users'][0]['id']);
    }

    public function testScheduleDoesNotExposeAdminBirthdays(): void
    {
        $this->adminUser->setBirthday(new \DateTimeImmutable('1988-04-10'));
        $this->entityManager->flush();

        $this->client->request('GET', '/api/schedule?dateFrom=2026-04-10&dateTo=2026-04-10');
        self::assertResponseIsSuccessful();

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $birthdayItems = array_values(array_filter(
            $payload['data'] ?? [],
            static fn (array $item): bool => 'birthday' === ($item['sourceType'] ?? null),
        ));

        self::assertSame([], $birthdayItems);
    }

    public function testScheduleExportHandlesItemsWithoutShiftType(): void
    {
        $vacation = new Vacation(
            new \DateTimeImmutable('2026-04-12'),
            new \DateTimeImmutable('2026-04-12'),
        );
        $vacation->addUser($this->regularUser);

        $this->entityManager->persist($vacation);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/schedule/export.csv?dateFrom=2026-04-10&dateTo=2026-04-12');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');

        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('"vacation"', $content);
    }
}
