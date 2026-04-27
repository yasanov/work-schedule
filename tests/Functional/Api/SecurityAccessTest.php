<?php

namespace App\Tests\Functional\Api;

use App\Tests\Support\ApiWebTestCase;

final class SecurityAccessTest extends ApiWebTestCase
{
    public function testGuestCannotAccessAdminApi(): void
    {
        $this->client->request('GET', '/api/admin/users');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/json');
    }

    public function testRoleUserCannotAccessAdminApi(): void
    {
        $this->client->loginUser($this->regularUser, 'main');
        $this->client->request('GET', '/api/admin/users');

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/json');
    }

    public function testRoleAdminCanAccessAdminApi(): void
    {
        $this->client->loginUser($this->adminUser, 'main');
        $this->client->request('GET', '/api/admin/users');

        self::assertResponseIsSuccessful();
    }
}
