<?php

namespace App\Catalog\Application\Query;

use App\Shared\Application\Bus\Query;

final class ListProductsQuery implements Query
{
    public function __construct(
        public readonly ?string $category,
        public readonly int $page,
        public readonly int $limit,
    ) {}
}
