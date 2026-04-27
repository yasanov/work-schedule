<?php

namespace App\Tests\Functional\Api;

use App\Tests\Support\ApiWebTestCase;

final class AdminRecurringShiftCrudTest extends ApiWebTestCase
{
    public function testAdminCannotCreateRecurringShiftWithInvalidTimezone(): void
    {
        $this->client->loginUser($this->adminUser, 'main');

        $this->client->request('POST', '/api/admin/recurring-shifts', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'shiftTypeId' => $this->defaultShiftType->getId()->toRfc4122(),
            'userIds' => [$this->regularUser->getId()->toRfc4122()],
            'startTime' => '09:00',
            'endTime' => '17:00',
            'rrule' => "DTSTART:20260410T000000Z\nRRULE:FREQ=DAILY;COUNT=2",
            'timezone' => 'Mars/Olympus',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame('content-type', 'application/json');

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(
            'Поле "timezone" должно быть корректным идентификатором временной зоны.',
            $payload['error']['message'] ?? null,
        );
    }
}
