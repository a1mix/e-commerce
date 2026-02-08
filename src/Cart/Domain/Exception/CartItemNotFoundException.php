<?php

namespace App\Cart\Domain\Exception;

final class CartItemNotFoundException extends \DomainException
{
    public static function withId(int $itemId): self
    {
        return new self(sprintf('Cart item with id %d not found.', $itemId));
    }
}
