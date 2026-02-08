<?php

namespace App\Catalog\Domain\Repository;

use App\Catalog\Domain\Entity\Product;

interface ProductRepositoryInterface
{
    /**
     * @return Product[]
     */
    public function findActiveByCategory(?string $category, int $limit, int $offset): array;

    public function findActiveById(int $id): ?Product;

    public function add(Product $product): void;

    public function findOneBySku(string $sku): ?Product;
}
