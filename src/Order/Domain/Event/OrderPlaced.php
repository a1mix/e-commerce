<?php

namespace App\Order\Domain\Event;

use App\Order\Domain\ValueObject\OrderId;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;

final class OrderPlaced implements DomainEvent
{
    private \DateTimeImmutable $occurredOn;

    public function __construct(
        private readonly OrderId $orderId,
        private readonly int $userId,
        private readonly Money $totalAmount,
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function orderId(): OrderId
    {
        return $this->orderId;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function totalAmount(): Money
    {
        return $this->totalAmount;
    }

    public function occurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }
}
