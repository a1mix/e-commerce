<?php

namespace App\Cart\Application\Query;

use App\Shared\Application\Bus\Query;

final class GetCartQuery implements Query
{
    public function __construct(
        public readonly int $userId,
    ) {}
}
