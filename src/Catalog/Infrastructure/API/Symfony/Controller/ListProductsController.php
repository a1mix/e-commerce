<?php

namespace App\Catalog\Infrastructure\API\Symfony\Controller;

use App\Catalog\Application\Query\ListProductsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ListProductsController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus
    ) {}

    #[Route(path: '/api/v1/catalog/products', name: 'api_v1_catalog_products_list', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $category = $request->query->get('category');
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 20);

        $result = $this->queryBus->ask(
            new ListProductsQuery(
                null !== $category ? (string) $category : null,
                max($page, 1),
                max($limit, 1)
            )
        );

        return new JsonResponse($result);
    }
}
