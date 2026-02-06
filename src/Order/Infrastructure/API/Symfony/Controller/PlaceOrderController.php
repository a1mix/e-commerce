<?php

namespace App\Order\Infrastructure\API\Symfony\Controller;

use App\Order\Application\Command\PlaceOrderCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PlaceOrderController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route(path: '/api/v1/orders', name: 'api_v1_orders_place', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $constraint = new Assert\Collection([
            'items' => [
                new Assert\NotBlank(),
                new Assert\All(
                    new Assert\Collection([
                        'productId' => [new Assert\NotBlank(), new Assert\Type('integer')],
                        'quantity' => [new Assert\NotBlank(), new Assert\Positive()],
                    ])
                ),
            ],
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
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $this->commandBus->dispatch(
            new PlaceOrderCommand(
                $user->getId(),
                $payload['items'],
            )
        );

        return new JsonResponse(status: JsonResponse::HTTP_CREATED);
    }
}
