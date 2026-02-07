<?php

namespace App\Order\Application\Command;

use App\Shared\Application\Bus\Command;

final class PlaceOrderCommand implements Command
{
    /**
     * @param array<array{productId:int, quantity:int}> $items
     */
    public function __construct(
        public readonly string $orderId,
        public readonly int $userId,
        public readonly array $items,
    ) {}
}
