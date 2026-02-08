<?php

namespace App\Catalog\Infrastructure\API\Symfony\Controller;

use App\Catalog\Application\Query\GetProductByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class GetProductController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus
    ) {}

    #[Route(path: '/api/v1/catalog/products/{id<\d+>}', name: 'api_v1_catalog_products_get', methods: ['GET'])]
    public function __invoke(int $id): JsonResponse
    {
        $result = $this->queryBus->ask(new GetProductByIdQuery($id));
        if (null === $result) {
            return new JsonResponse(['error' => 'Product not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse($result);
    }
}
