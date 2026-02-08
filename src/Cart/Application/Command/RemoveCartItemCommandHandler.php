<?php

namespace App\Cart\Application\Command;

use App\Cart\Domain\Exception\CartNotFoundException;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\Bus\CommandHandler;
use Doctrine\ORM\EntityManagerInterface;

final class RemoveCartItemCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly CartRepositoryInterface $carts,
        private readonly EntityManagerInterface $em,
    ) {}

    public function __invoke(RemoveCartItemCommand $command): void
    {
        $this->em->wrapInTransaction(function () use ($command): void {
            $cart = $this->carts->findByUserId($command->userId);
            if (null === $cart) {
                throw CartNotFoundException::forUserId($command->userId);
            }

            $cart->removeItem($command->itemId);
            $this->carts->add($cart);
        });
    }
}
