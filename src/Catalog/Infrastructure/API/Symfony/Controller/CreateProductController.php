<?php

namespace App\Catalog\Infrastructure\API\Symfony\Controller;

use App\Catalog\Application\Command\CreateProductCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_ADMIN')]
final class CreateProductController extends AbstractController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route(path: '/api/v1/catalog/products', name: 'api_v1_catalog_products_create', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $constraint = new Assert\Collection([
            'name' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'sku' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'category' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'price' => [new Assert\NotBlank(), new Assert\Positive()],
            'currency' => [new Assert\NotBlank(), new Assert\Regex('/^[A-Za-z]{3}$/')],
            'status' => new Assert\Optional([new Assert\Choice(choices: ['active', 'inactive'])]),
            'stockQuantity' => new Assert\Optional([new Assert\Type('integer'), new Assert\PositiveOrZero()]),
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

        try {
            $this->commandBus->dispatch(
                new CreateProductCommand(
                    (string) $payload['name'],
                    (string) $payload['sku'],
                    (string) $payload['category'],
                    (float) $payload['price'],
                    strtoupper((string) $payload['currency']),
                    (string) ($payload['status'] ?? 'active'),
                    (int) ($payload['stockQuantity'] ?? 0),
                )
            );
        } catch (HandlerFailedException $e) {
            $previous = $e->getPrevious();
            if ($previous instanceof \DomainException) {
                return new JsonResponse(['error' => $previous->getMessage()], JsonResponse::HTTP_CONFLICT);
            }

            throw $e;
        } catch (\DomainException $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return new JsonResponse(status: JsonResponse::HTTP_CREATED);
    }
}
