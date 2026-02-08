<?php

namespace App\Cart\Application\Command;

use App\Shared\Application\Bus\Command;

final class RemoveCartItemCommand implements Command
{
    public function __construct(
        public readonly int $userId,
        public readonly int $itemId,
    ) {}
}
