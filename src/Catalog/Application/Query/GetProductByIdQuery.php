<?php

namespace App\Catalog\Application\Query;

use App\Shared\Application\Bus\Query;

final class GetProductByIdQuery implements Query
{
    public function __construct(
        public readonly int $id,
    ) {}
}
