<?php

namespace App\Tests\Unit\Order\Domain\Entity;

use App\Order\Domain\Entity\Order;
use App\Order\Domain\Event\OrderPlaced;
use App\Order\Domain\ValueObject\OrderId;
use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class OrderTest extends TestCase
{
    public function testPlaceOrderCreatesOrderWithCorrectData(): void
    {
        $orderId = OrderId::generate();
        $userId = 123;
        $lines = new OrderLineCollection(
            new OrderLine(1, 2, Money::fromFloat(100.00, 'USD')),
            new OrderLine(2, 1, Money::fromFloat(50.00, 'USD'))
        );

        $order = Order::place($orderId, $userId, $lines);

        $this->assertEquals($orderId->value(), $order->id()->value());
        $this->assertEquals(250.00, $order->pullDomainEvents()[0]->totalAmount()->toFloat());
    }

    public function testPlaceOrderRecordsOrderPlacedEvent(): void
    {
        $orderId = OrderId::generate();
        $userId = 123;
        $lines = new OrderLineCollection(
            new OrderLine(1, 1, Money::fromFloat(100.00, 'USD'))
        );

        $order = Order::place($orderId, $userId, $lines);

        $events = $order->pullDomainEvents();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderPlaced::class, $events[0]);
        $this->assertEquals($orderId->value(), $events[0]->orderId()->value());
        $this->assertEquals($userId, $events[0]->userId());
    }

    public function testPullDomainEventsClearsEvents(): void
    {
        $order = Order::place(
            OrderId::generate(),
            123,
            new OrderLineCollection(
                new OrderLine(1, 1, Money::fromFloat(100.00, 'USD'))
            )
        );

        $events1 = $order->pullDomainEvents();
        $events2 = $order->pullDomainEvents();

        $this->assertCount(1, $events1);
        $this->assertCount(0, $events2);
    }
}
