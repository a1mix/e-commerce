<?php

namespace App\Order\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Money;

final class OrderLineCollection
{
    /** @var OrderLine[] */
    private array $lines;

    public function __construct(OrderLine ...$lines)
    {
        $this->lines = $lines;
    }

    /**
     * @return OrderLine[]
     */
    public function all(): array
    {
        return $this->lines;
    }

    public function totalAmount(): Money
    {
        if ([] === $this->lines) {
            return Money::zero('USD');
        }

        $currency = $this->lines[0]->unitPrice->currency();
        $total = Money::zero($currency);
        foreach ($this->lines as $line) {
            $total = $total->add($line->lineTotal());
        }

        return $total;
    }
}
