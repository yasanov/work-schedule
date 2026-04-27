<?php

namespace App\Tests\Functional\Api;

use App\Tests\Support\ApiWebTestCase;

final class DirectoryApiTest extends ApiWebTestCase
{
    public function testBirthdaysFilterUsesMonthAndDayRange(): void
    {
        $this->client->request('GET', '/api/birthdays?dateFrom=2026-04-10&dateTo=2026-04-12');
        self::assertResponseIsSuccessful();

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $items = $payload['data'] ?? [];

        self::assertCount(2, $items);
        self::assertSame('1990-04-11', $items[0]['birthday']);
        self::assertSame('1992-04-12', $items[1]['birthday']);
    }
}
