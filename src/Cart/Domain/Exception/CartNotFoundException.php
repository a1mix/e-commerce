<?php

namespace App\Cart\Domain\Exception;

final class CartNotFoundException extends \DomainException
{
    public static function forUserId(int $userId): self
    {
        return new self(sprintf('Cart for user id %d not found.', $userId));
    }
}
