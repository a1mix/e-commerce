<?php

namespace App\Catalog\Application\Command;

use App\Shared\Application\Bus\Command;

final class CreateProductCommand implements Command
{
    public function __construct(
        public readonly string $name,
        public readonly string $sku,
        public readonly string $category,
        public readonly float $price,
        public readonly string $currency,
        public readonly string $status,
        public readonly int $stockQuantity,
    ) {}
}
