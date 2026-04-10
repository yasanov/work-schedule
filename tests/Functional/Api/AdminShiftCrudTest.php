<?php

namespace App\Tests\Functional\Api;

use App\Tests\Support\ApiWebTestCase;

final class AdminShiftCrudTest extends ApiWebTestCase
{
    public function testAdminCanCreateUpdateAndDeleteShift(): void
    {
        $this->client->loginUser($this->adminUser, 'main');

        $this->client->request('POST', '/api/admin/shifts', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'shiftTypeId' => $this->defaultShiftType->getId()->toRfc4122(),
            'userIds' => [$this->regularUser->getId()->toRfc4122()],
            'startAt' => '2026-04-20T09:00:00+00:00',
            'endAt' => '2026-04-20T17:00:00+00:00',
            'comment' => 'Тестовая смена',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);

        $createdPayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $shiftId = (string) $createdPayload['data']['id'];
        self::assertNotSame('', $shiftId);

        $this->client->request('PATCH', '/api/admin/shifts/'.$shiftId, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'comment' => 'Обновленный комментарий',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $updatedPayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Обновленный комментарий', $updatedPayload['data']['comment']);

        $this->client->request('DELETE', '/api/admin/shifts/'.$shiftId);
        self::assertResponseStatusCodeSame(204);
    }
}
