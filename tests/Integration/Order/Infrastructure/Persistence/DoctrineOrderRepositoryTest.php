<?php

namespace App\Tests\Integration\Order\Infrastructure\Persistence;

use App\Order\Domain\Repository\OrderRepositoryInterface;
use App\Order\Domain\ValueObject\OrderId;
use App\Tests\Builder\Order\OrderBuilder;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversNothing]
final class DoctrineOrderRepositoryTest extends KernelTestCase
{
    private OrderRepositoryInterface $repository;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->repository = $container->get(OrderRepositoryInterface::class);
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

    public function testCanSaveAndRetrieveOrder(): void
    {
        $order = (new OrderBuilder())
            ->withUserId(123)
            ->withItem(1, 2, 100.00)
            ->build()
        ;

        $this->repository->add($order);
        $this->em->flush();
        $this->em->clear();

        $retrieved = $this->repository->getById($order->id());

        $this->assertNotNull($retrieved);
        $this->assertEquals($order->id()->value(), $retrieved->id()->value());
    }

    public function testReturnsNullForNonExistentOrder(): void
    {
        $nonExistentId = OrderId::generate();

        $result = $this->repository->getById($nonExistentId);

        $this->assertNull($result);
    }

    public function testCanSaveMultipleOrders(): void
    {
        $order1 = (new OrderBuilder())
            ->withUserId(1)
            ->withItem(1, 1, 100.00)
            ->build()
        ;

        $order2 = (new OrderBuilder())
            ->withUserId(2)
            ->withItem(2, 1, 200.00)
            ->build()
        ;

        $this->repository->add($order1);
        $this->repository->add($order2);
        $this->em->flush();
        $this->em->clear();

        $retrieved1 = $this->repository->getById($order1->id());
        $retrieved2 = $this->repository->getById($order2->id());

        $this->assertNotNull($retrieved1);
        $this->assertNotNull($retrieved2);
        $this->assertNotEquals($retrieved1->id()->value(), $retrieved2->id()->value());
    }
}
