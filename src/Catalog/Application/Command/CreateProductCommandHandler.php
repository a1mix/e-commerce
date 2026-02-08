<?php

namespace App\Catalog\Application\Command;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Bus\CommandHandler;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\EntityManagerInterface;

final class CreateProductCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly EntityManagerInterface $em,
    ) {}

    public function __invoke(CreateProductCommand $command): void
    {
        if (null !== $this->products->findOneBySku($command->sku)) {
            throw new \DomainException('Product with this SKU already exists.');
        }

        $product = new Product(
            $command->name,
            $command->sku,
            $command->category,
            Money::fromFloat($command->price, $command->currency),
            $command->status,
            $command->stockQuantity
        );

        $this->em->wrapInTransaction(function () use ($product): void {
            $this->products->add($product);
        });
    }
}
