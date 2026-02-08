<?php

namespace App\Cart\Infrastructure\Persistence;

use App\Cart\Domain\Entity\Cart;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;

final class DoctrineCartRepository implements CartRepositoryInterface
{
    private ObjectRepository $repository;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {
        $this->repository = $em->getRepository(Cart::class);
    }

    public function findByUserId(int $userId): ?Cart
    {
        return $this->repository->findOneBy(['userId' => $userId]);
    }

    public function add(Cart $cart): void
    {
        $this->em->persist($cart);
    }
}
