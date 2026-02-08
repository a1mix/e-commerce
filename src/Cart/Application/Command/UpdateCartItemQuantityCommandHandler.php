<?php

namespace App\Cart\Application\Command;

use App\Cart\Domain\Exception\CartNotFoundException;
use App\Cart\Domain\Exception\CartItemNotFoundException;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Bus\CommandHandler;
use Doctrine\ORM\EntityManagerInterface;

final class UpdateCartItemQuantityCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly CartRepositoryInterface $carts,
        private readonly ProductRepositoryInterface $products,
        private readonly EntityManagerInterface $em,
    ) {}

    public function __invoke(UpdateCartItemQuantityCommand $command): void
    {
        $this->em->wrapInTransaction(function () use ($command): void {
            $cart = $this->carts->findByUserId($command->userId);
            if (null === $cart) {
                throw CartNotFoundException::forUserId($command->userId);
            }

            $item = $cart->itemById($command->itemId);
            if (null === $item) {
                throw CartItemNotFoundException::withId($command->itemId);
            }

            $product = $this->products->findActiveById($item->productId());
            if (null === $product) {
                throw new \DomainException(sprintf('Product with id %d not found or inactive.', $item->productId()));
            }

            if (!$product->hasAvailableStock($command->quantity)) {
                throw new \DomainException(sprintf('Insufficient stock for product id %d.', $item->productId()));
            }

            $cart->updateItemQuantity($command->itemId, $command->quantity, $product->price());
            $this->carts->add($cart);
        });
    }
}
