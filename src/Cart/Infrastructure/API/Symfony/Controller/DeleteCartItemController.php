<?php

namespace App\Cart\Infrastructure\API\Symfony\Controller;

use App\Cart\Application\Command\RemoveCartItemCommand;
use App\Cart\Domain\Exception\CartItemNotFoundException;
use App\Cart\Domain\Exception\CartNotFoundException;
use App\Shared\Application\Bus\CommandBusInterface;
use App\User\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Routing\Attribute\Route;

final class DeleteCartItemController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
    ) {}

    #[Route(path: '/api/v1/cart/items/{itemId<\d+>}', name: 'api_v1_cart_items_delete', methods: ['DELETE'])]
    public function __invoke(int $itemId): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getId()) {
            return new JsonResponse(['error' => 'Unauthorized'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        try {
            $this->commandBus->dispatch(new RemoveCartItemCommand($user->getId(), $itemId));
        } catch (HandlerFailedException $e) {
            $previous = $e->getPrevious();
            if ($previous instanceof CartNotFoundException || $previous instanceof CartItemNotFoundException) {
                return new JsonResponse(['error' => $previous->getMessage()], JsonResponse::HTTP_NOT_FOUND);
            }
            if ($previous instanceof \DomainException) {
                return new JsonResponse(['error' => $previous->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            throw $e;
        } catch (CartNotFoundException|CartItemNotFoundException $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_NOT_FOUND);
        } catch (\DomainException $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
