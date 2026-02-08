<?php

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;

final class DoctrineProductRepository implements ProductRepositoryInterface
{
    private ObjectRepository $repository;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {
        $this->repository = $em->getRepository(Product::class);
    }

    public function findActiveByCategory(?string $category, int $limit, int $offset): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.status = :status')
            ->setParameter('status', 'active')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->orderBy('p.id', 'DESC')
        ;

        if (null !== $category) {
            $qb->andWhere('p.category = :category')
                ->setParameter('category', $category)
            ;
        }

        return $qb->getQuery()->getResult();
    }

    public function findActiveById(int $id): ?Product
    {
        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.id = :id')
            ->andWhere('p.status = :status')
            ->setParameter('id', $id)
            ->setParameter('status', 'active')
            ->setMaxResults(1)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function add(Product $product): void
    {
        $this->em->persist($product);
    }

    public function findOneBySku(string $sku): ?Product
    {
        return $this->repository->findOneBy(['sku' => $sku]);
    }
}
