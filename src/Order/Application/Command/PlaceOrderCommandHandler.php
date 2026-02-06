<?php

namespace App\Order\Application\Command;

use App\Order\Domain\Entity\Order;
use App\Order\Domain\Repository\OrderRepositoryInterface;
use App\Order\Domain\ValueObject\OrderId;
use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Shared\Application\Bus\CommandHandler;
use App\Shared\Domain\Bus\Event\DomainEventPublisherInterface;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\EntityManagerInterface;

final class PlaceOrderCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {}

    public function __invoke(PlaceOrderCommand $command): void
    {
        $this->em->wrapInTransaction(function () use ($command): void {
            $lines = [];

            foreach ($command->items as $item) {
                $lines[] = new OrderLine(
                    $item['productId'],
                    $item['quantity'],
                    Money::fromFloat(100, 'USD') // заглушка, в реальности берём цену из Catalog
                );
            }

            $order = Order::place(
                OrderId::generate(),
                $command->userId,
                new OrderLineCollection(...$lines)
            );

            $this->orders->add($order);

            $this->eventPublisher->publish(...$order->pullDomainEvents());
        });
    }
}
