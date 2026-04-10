<?php

namespace App\Tests\Support;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\ShiftType;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;
    protected User $adminUser;
    protected User $regularUser;
    protected User $secondUser;
    protected ShiftType $defaultShiftType;
    protected Profession $defaultProfession;
    protected Department $defaultDepartment;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $this->resetSchema();
        $this->seedReferenceData();
    }

    private function resetSchema(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        if ([] === $metadata) {
            return;
        }

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function seedReferenceData(): void
    {
        $this->defaultProfession = new Profession('Инженер');
        $this->defaultDepartment = new Department('Производство');
        $this->defaultShiftType = new ShiftType('Дневная', 480);

        $this->adminUser = new User(
            'admin@test.local',
            'Администратор',
            $this->defaultProfession,
            $this->defaultDepartment,
        );
        $this->adminUser->setRoles(['ROLE_ADMIN']);
        $this->adminUser->setPassword('test');

        $this->regularUser = new User(
            'user1@test.local',
            'Иван Иванов',
            $this->defaultProfession,
            $this->defaultDepartment,
        );
        $this->regularUser->setRoles(['ROLE_USER']);
        $this->regularUser->setPassword('test');
        $this->regularUser->setBirthday(new \DateTimeImmutable('1990-04-11'));

        $this->secondUser = new User(
            'user2@test.local',
            'Петр Петров',
            $this->defaultProfession,
            $this->defaultDepartment,
        );
        $this->secondUser->setRoles(['ROLE_USER']);
        $this->secondUser->setPassword('test');
        $this->secondUser->setBirthday(new \DateTimeImmutable('1992-04-12'));

        $this->entityManager->persist($this->defaultProfession);
        $this->entityManager->persist($this->defaultDepartment);
        $this->entityManager->persist($this->defaultShiftType);
        $this->entityManager->persist($this->adminUser);
        $this->entityManager->persist($this->regularUser);
        $this->entityManager->persist($this->secondUser);
        $this->entityManager->flush();
    }
}
