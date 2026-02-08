<?php

namespace App\Cart\Infrastructure\API\Symfony\Controller;

use App\Cart\Application\Command\AddCartItemCommand;
use App\Cart\Application\Query\GetCartQuery;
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

final class AddCartItemController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route(path: '/api/v1/cart/items', name: 'api_v1_cart_items_add', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $constraint = new Assert\Collection([
            'productId' => [new Assert\NotBlank(), new Assert\Type('integer'), new Assert\Positive()],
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
                new AddCartItemCommand(
                    $user->getId(),
                    (int) $payload['productId'],
                    (int) $payload['quantity']
                )
            );
        } catch (HandlerFailedException $e) {
            $previous = $e->getPrevious();
            if ($previous instanceof \DomainException) {
                return new JsonResponse(['error' => $previous->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            throw $e;
        } catch (\DomainException $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $result = $this->queryBus->ask(new GetCartQuery($user->getId()));

        return new JsonResponse($result, JsonResponse::HTTP_CREATED);
    }
}
