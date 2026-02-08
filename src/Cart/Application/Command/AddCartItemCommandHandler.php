<?php

namespace App\Cart\Application\Command;

use App\Cart\Domain\Entity\Cart;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Bus\CommandHandler;
use Doctrine\ORM\EntityManagerInterface;

final class AddCartItemCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly CartRepositoryInterface $carts,
        private readonly ProductRepositoryInterface $products,
        private readonly EntityManagerInterface $em,
    ) {}

    public function __invoke(AddCartItemCommand $command): void
    {
        $this->em->wrapInTransaction(function () use ($command): void {
            $product = $this->products->findActiveById($command->productId);
            if (null === $product) {
                throw new \DomainException(sprintf('Product with id %d not found or inactive.', $command->productId));
            }

            $cart = $this->carts->findByUserId($command->userId) ?? Cart::createForUser($command->userId);

            $newQuantity = $cart->quantityForProduct($command->productId) + $command->quantity;
            if (!$product->hasAvailableStock($newQuantity)) {
                throw new \DomainException(sprintf('Insufficient stock for product id %d.', $command->productId));
            }

            $cart->addItem($command->productId, $command->quantity, $product->price());

            $this->carts->add($cart);
        });
    }
}
