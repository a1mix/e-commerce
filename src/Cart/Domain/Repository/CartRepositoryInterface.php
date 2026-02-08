<?php

namespace App\Cart\Domain\Repository;

use App\Cart\Domain\Entity\Cart;

interface CartRepositoryInterface
{
    public function findByUserId(int $userId): ?Cart;

    public function add(Cart $cart): void;
}
