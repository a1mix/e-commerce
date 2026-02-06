<?php

namespace App\Catalog\Application\Query;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Bus\QueryHandler;

final class ListProductsQueryHandler implements QueryHandler
{
    public function __construct(
        private readonly ProductRepositoryInterface $products
    ) {}

    public function __invoke(ListProductsQuery $query): array
    {
        $offset = ($query->page - 1) * $query->limit;

        return array_map(
            static fn ($product) => [
                'id' => $product->id(),
                'name' => $product->getName(),
                'sku' => $product->getSku(),
                'category' => $product->getCategory(),
                'price' => $product->price()->toFloat(),
                'currency' => $product->price()->currency(),
                'status' => $product->status(),
            ],
            $this->products->findActiveByCategory($query->category, $query->limit, $offset)
        );
    }
}
