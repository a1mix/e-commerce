<?php

namespace App\Tests\Builder\Order;

use App\Order\Domain\Entity\Order;
use App\Order\Domain\ValueObject\OrderId;
use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Shared\Domain\ValueObject\Money;

final class OrderBuilder
{
    private OrderId $orderId;
    private int $userId = 1;
    private array $items = [];

    public function __construct()
    {
        $this->orderId = OrderId::generate();
    }

    public function withOrderId(OrderId $orderId): self
    {
        $clone = clone $this;
        $clone->orderId = $orderId;

        return $clone;
    }

    public function withUserId(int $userId): self
    {
        $clone = clone $this;
        $clone->userId = $userId;

        return $clone;
    }

    public function withItem(int $productId, int $quantity, float $unitPrice, string $currency = 'USD'): self
    {
        $clone = clone $this;
        $clone->items[] = [
            'productId' => $productId,
            'quantity' => $quantity,
            'unitPrice' => $unitPrice,
            'currency' => $currency,
        ];

        return $clone;
    }

    public function build(): Order
    {
        $lines = [];
        foreach ($this->items as $item) {
            $lines[] = new OrderLine(
                $item['productId'],
                $item['quantity'],
                Money::fromFloat($item['unitPrice'], $item['currency'])
            );
        }

        if ([] === $lines) {
            // Default item if none provided
            $lines[] = new OrderLine(1, 1, Money::fromFloat(100.00, 'USD'));
        }

        return Order::place(
            $this->orderId,
            $this->userId,
            new OrderLineCollection(...$lines)
        );
    }
}
