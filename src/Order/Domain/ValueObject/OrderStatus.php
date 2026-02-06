<?php

namespace App\Order\Domain\ValueObject;

final class OrderStatus
{
    private const NEW = 'NEW';
    private const PENDING_PAYMENT = 'PENDING_PAYMENT';
    private const PAID = 'PAID';
    private const SHIPPED = 'SHIPPED';
    private const COMPLETED = 'COMPLETED';
    private const CANCELLED = 'CANCELLED';

    private function __construct(
        private readonly string $value
    ) {}

    public static function new(): self
    {
        return new self(self::NEW);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function paid(): self
    {
        return new self(self::PAID);
    }
}
