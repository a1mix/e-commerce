<?php

namespace App\Order\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Money;

final class OrderLine
{
    public function __construct(
        public readonly int $productId,
        public readonly int $quantity,
        public readonly Money $unitPrice,
    ) {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
    }

    public function lineTotal(): Money
    {
        return new Money($this->unitPrice->amount() * $this->quantity, $this->unitPrice->currency());
    }
}
