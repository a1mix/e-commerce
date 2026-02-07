<?php

namespace App\Order\Application\Command;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Order\Domain\Entity\Order;
use App\Order\Domain\Repository\OrderRepositoryInterface;
use App\Order\Domain\ValueObject\OrderId;
use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Shared\Application\Bus\CommandHandler;
use App\Shared\Domain\Bus\Event\DomainEventPublisherInterface;
use Doctrine\ORM\EntityManagerInterface;

final class PlaceOrderCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
        private readonly EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {}

    public function __invoke(PlaceOrderCommand $command): void
    {
        $this->em->wrapInTransaction(function () use ($command): void {
            $lines = [];
            $orderCurrency = null;

            foreach ($command->items as $item) {
                $product = $this->products->findActiveById($item['productId']);
                if (null === $product) {
                    throw new \DomainException(sprintf('Product with id %d not found or inactive.', $item['productId']));
                }

                if (!$product->hasAvailableStock($item['quantity'])) {
                    throw new \DomainException(sprintf('Insufficient stock for product id %d.', $item['productId']));
                }

                $productPrice = $product->price();
                if (null === $orderCurrency) {
                    $orderCurrency = $productPrice->currency();
                } elseif ($orderCurrency !== $productPrice->currency()) {
                    throw new \DomainException('All order items must have the same currency.');
                }

                $product->reserveStock($item['quantity']);

                $lines[] = new OrderLine(
                    $item['productId'],
                    $item['quantity'],
                    $productPrice
                );
            }

            $order = Order::place(
                OrderId::fromString($command->orderId),
                $command->userId,
                new OrderLineCollection(...$lines)
            );

            $this->orders->add($order);

            $this->eventPublisher->publish(...$order->pullDomainEvents());
        });
    }
}
