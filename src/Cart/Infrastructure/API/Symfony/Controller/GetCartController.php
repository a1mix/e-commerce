<?php

namespace App\Cart\Infrastructure\API\Symfony\Controller;

use App\Cart\Application\Query\GetCartQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\User\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class GetCartController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus,
    ) {}

    #[Route(path: '/api/v1/cart', name: 'api_v1_cart_get', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getId()) {
            return new JsonResponse(['error' => 'Unauthorized'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $result = $this->queryBus->ask(new GetCartQuery($user->getId()));

        return new JsonResponse($result);
    }
}
