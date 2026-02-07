<?php

namespace App\Tests\Functional\API\Order;

use App\Catalog\Domain\Entity\Product;
use App\Shared\Domain\ValueObject\Money;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[CoversNothing]
final class PlaceOrderControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserRepositoryInterface $userRepository;
    private UserPasswordHasherInterface $passwordHasher;
    private int $product1Id;
    private int $product2Id;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $this->client->disableReboot();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->userRepository = $container->get(UserRepositoryInterface::class);
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->beginTransaction();

        // Create test user
        $user = new User('test@example.com');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
        $this->userRepository->add($user);

        $product1 = new Product('Order Product 1', 'ORDER-SKU-001', 'electronics', Money::fromFloat(100.00, 'USD'), 'active', 10);
        $product2 = new Product('Order Product 2', 'ORDER-SKU-002', 'electronics', Money::fromFloat(200.00, 'USD'), 'active', 10);
        $this->em->persist($product1);
        $this->em->persist($product2);
        $this->em->flush();

        $this->product1Id = $product1->id() ?? throw new \RuntimeException('Failed to create product 1 for test.');
        $this->product2Id = $product2->id() ?? throw new \RuntimeException('Failed to create product 2 for test.');
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }

        parent::tearDown();
    }

    public function testPlaceOrderRequiresAuthentication(): void
    {
        $payload = [
            'items' => [
                ['productId' => 1, 'quantity' => 2],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testPlaceOrderWithValidData(): void
    {
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => $this->product1Id, 'quantity' => 2],
                ['productId' => $this->product2Id, 'quantity' => 1],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('orderId', $response);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $response['orderId']
        );
    }

    public function testPlaceOrderWithUnknownProductReturnsUnprocessableEntity(): void
    {
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => 999999, 'quantity' => 1],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testPlaceOrderWithInactiveProductReturnsUnprocessableEntity(): void
    {
        $inactiveProduct = new Product('Inactive Product', 'ORDER-SKU-INACTIVE', 'electronics', Money::fromFloat(50.00, 'USD'), 'inactive', 10);
        $this->em->persist($inactiveProduct);
        $this->em->flush();

        $inactiveProductId = $inactiveProduct->id() ?? throw new \RuntimeException('Failed to create inactive product for test.');
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => $inactiveProductId, 'quantity' => 1],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testPlaceOrderWithDifferentCurrenciesReturnsUnprocessableEntity(): void
    {
        $eurProduct = new Product('EUR Product', 'ORDER-SKU-EUR', 'electronics', Money::fromFloat(70.00, 'EUR'), 'active', 10);
        $this->em->persist($eurProduct);
        $this->em->flush();

        $eurProductId = $eurProduct->id() ?? throw new \RuntimeException('Failed to create EUR product for test.');
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => $this->product1Id, 'quantity' => 1],
                ['productId' => $eurProductId, 'quantity' => 1],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testPlaceOrderWithInvalidItems(): void
    {
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => 'invalid', 'quantity' => 2],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        // Should fail validation
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $this->client->getResponse()->getStatusCode());
    }

    public function testPlaceOrderWithInsufficientStockReturnsUnprocessableEntity(): void
    {
        $token = $this->loginAndGetToken();

        $payload = [
            'items' => [
                ['productId' => $this->product1Id, 'quantity' => 999],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/v1/orders',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    private function loginAndGetToken(): string
    {
        $this->client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'test@example.com',
                'password' => 'password123',
            ])
        );

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $loginData = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('token', $loginData);
        $this->assertNotEmpty($loginData['token']);

        return $loginData['token'];
    }
}
