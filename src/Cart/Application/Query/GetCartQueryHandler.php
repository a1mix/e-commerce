<?php

namespace App\Cart\Application\Query;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\Bus\QueryHandler;

final class GetCartQueryHandler implements QueryHandler
{
    public function __construct(
        private readonly CartRepositoryInterface $carts,
    ) {}

    public function __invoke(GetCartQuery $query): array
    {
        $cart = $this->carts->findByUserId($query->userId);
        if (null === $cart) {
            return [
                'items' => [],
                'total' => 0.0,
                'currency' => null,
            ];
        }

        $items = array_map(
            static fn ($item) => [
                'itemId' => $item->id(),
                'productId' => $item->productId(),
                'quantity' => $item->quantity(),
                'unitPrice' => $item->unitPrice()->toFloat(),
                'currency' => $item->currency(),
                'lineTotal' => $item->lineTotal()->toFloat(),
            ],
            $cart->items()
        );

        $total = $cart->total();

        return [
            'items' => $items,
            'total' => null === $total ? 0.0 : $total->toFloat(),
            'currency' => null === $total ? null : $total->currency(),
        ];
    }
}
