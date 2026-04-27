<?php

namespace App\Tests\Functional\Api;

use App\Tests\Support\ApiWebTestCase;

final class AdminUserApiTest extends ApiWebTestCase
{
    public function testAdminCannotCreateUserWithDuplicateEmail(): void
    {
        $this->client->loginUser($this->adminUser, 'main');

        $this->client->request('POST', '/api/admin/users', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'USER1@test.local',
            'password' => 'ChangeMe123!',
            'fullName' => 'Duplicate User',
            'roles' => ['ROLE_USER'],
            'professionId' => $this->defaultProfession->getId()->toRfc4122(),
            'departmentId' => $this->defaultDepartment->getId()->toRfc4122(),
            'birthday' => '1991-01-01',
            'isActive' => true,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('content-type', 'application/json');

        $payload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Пользователь с таким email уже существует.', $payload['error']['message'] ?? null);
    }
}
