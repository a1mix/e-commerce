<?php

namespace App\Tests\Integration\User\Infrastructure\Persistence;

use App\Tests\Builder\User\UserBuilder;
use App\User\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversNothing]
final class DoctrineUserRepositoryTest extends KernelTestCase
{
    private UserRepositoryInterface $repository;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->repository = $container->get(UserRepositoryInterface::class);
        $this->em = $container->get(EntityManagerInterface::class);

        $this->em->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }

        parent::tearDown();
    }

    public function testCanSaveAndRetrieveUserByEmail(): void
    {
        $user = (new UserBuilder())
            ->withEmail('test@example.com')
            ->build()
        ;

        $user->setPassword('hashed_password');

        $this->repository->add($user);
        $this->em->flush();
        $this->em->clear();

        $retrieved = $this->repository->findOneByEmail('test@example.com');

        $this->assertNotNull($retrieved);
        $this->assertEquals('test@example.com', $retrieved->getEmail());
    }

    public function testEmailIsCaseInsensitive(): void
    {
        $user = (new UserBuilder())
            ->withEmail('Test@Example.COM')
            ->build()
        ;

        $user->setPassword('hashed_password');

        $this->repository->add($user);
        $this->em->flush();
        $this->em->clear();

        $retrieved = $this->repository->findOneByEmail('test@example.com');

        $this->assertNotNull($retrieved);
        $this->assertEquals('test@example.com', $retrieved->getEmail());
    }

    public function testReturnsNullForNonExistentEmail(): void
    {
        $result = $this->repository->findOneByEmail('nonexistent@example.com');

        $this->assertNull($result);
    }
}
