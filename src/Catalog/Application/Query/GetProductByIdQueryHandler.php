<?php

namespace App\Catalog\Application\Query;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Bus\QueryHandler;

final class GetProductByIdQueryHandler implements QueryHandler
{
    public function __construct(
        private readonly ProductRepositoryInterface $products
    ) {}

    public function __invoke(GetProductByIdQuery $query): ?array
    {
        $product = $this->products->findActiveById($query->id);
        if (null === $product) {
            return null;
        }

        return [
            'id' => $product->id(),
            'name' => $product->getName(),
            'sku' => $product->getSku(),
            'category' => $product->getCategory(),
            'price' => $product->price()->toFloat(),
            'currency' => $product->price()->currency(),
            'status' => $product->status(),
            'stockQuantity' => $product->stockQuantity(),
        ];
    }
}
