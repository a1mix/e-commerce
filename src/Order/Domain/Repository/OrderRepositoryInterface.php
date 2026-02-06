<?php

namespace App\Order\Domain\Repository;

use App\Order\Domain\Entity\Order;
use App\Order\Domain\ValueObject\OrderId;

interface OrderRepositoryInterface
{
    public function add(Order $order): void;

    public function getById(OrderId $id): ?Order;
}
