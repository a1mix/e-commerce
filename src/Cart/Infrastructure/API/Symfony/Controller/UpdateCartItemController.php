<?php

namespace App\Cart\Infrastructure\API\Symfony\Controller;

use App\Cart\Application\Command\UpdateCartItemQuantityCommand;
use App\Cart\Application\Query\GetCartQuery;
use App\Cart\Domain\Exception\CartItemNotFoundException;
use App\Cart\Domain\Exception\CartNotFoundException;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\User\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UpdateCartItemController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route(path: '/api/v1/cart/items/{itemId<\d+>}', name: 'api_v1_cart_items_update', methods: ['PATCH'])]
    public function __invoke(int $itemId, Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $constraint = new Assert\Collection([
            'quantity' => [new Assert\NotBlank(), new Assert\Type('integer'), new Assert\Positive()],
        ]);

        $violations = $this->validator->validate($payload, $constraint);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }

            return new JsonResponse(['errors' => $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getId()) {
            return new JsonResponse(['error' => 'Unauthorized'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        try {
            $this->commandBus->dispatch(
                new UpdateCartItemQuantityCommand(
                    $user->getId(),
                    $itemId,
                    (int) $payload['quantity']
                )
            );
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

        $result = $this->queryBus->ask(new GetCartQuery($user->getId()));

        return new JsonResponse($result);
    }
}
