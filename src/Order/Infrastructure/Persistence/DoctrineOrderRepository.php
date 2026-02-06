<?php

namespace App\Order\Infrastructure\Persistence;

use App\Order\Domain\Entity\Order;
use App\Order\Domain\Repository\OrderRepositoryInterface;
use App\Order\Domain\ValueObject\OrderId;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;

final class DoctrineOrderRepository implements OrderRepositoryInterface
{
    private ObjectRepository $repository;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {
        $this->repository = $em->getRepository(Order::class);
    }

    public function add(Order $order): void
    {
        $this->em->persist($order);
    }

    public function getById(OrderId $id): ?Order
    {
        return $this->repository->find($id->value());
    }
}
