<?php

namespace App\Tests\Functional\Admin;

use App\Entity\User;
use App\Tests\Support\ApiWebTestCase;

final class AdminDashboardTest extends ApiWebTestCase
{
    public function testAdminDashboardOpensForAdminUser(): void
    {
        $this->client->loginUser($this->adminUser, 'main');
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('http://localhost/admin/user');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testAdminCanOpenNewEntityForms(): void
    {
        $this->client->loginUser($this->adminUser, 'main');

        $this->client->request('GET', '/admin/shift/new');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/user/new');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/recurring-shift/new');
        self::assertResponseIsSuccessful();
    }

    public function testInactiveUsersAreHiddenFromShiftSelectors(): void
    {
        $inactiveUser = new User(
            'inactive.user@test.local',
            'Inactive User',
            $this->defaultProfession,
            $this->defaultDepartment,
        );
        $inactiveUser->setPassword('test');
        $inactiveUser->deactivate();

        $this->entityManager->persist($inactiveUser);
        $this->entityManager->flush();

        $this->client->loginUser($this->adminUser, 'main');
        $this->client->request('GET', '/admin/shift/new');
        self::assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Inactive User', $content);
        self::assertStringContainsString('Иван Иванов', $content);
    }
}
