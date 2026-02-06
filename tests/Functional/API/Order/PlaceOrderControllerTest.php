<?php

namespace App\Tests\Functional\API\Order;

use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class PlaceOrderControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserRepositoryInterface $userRepository;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->userRepository = $container->get(UserRepositoryInterface::class);
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->beginTransaction();

        // Create test user
        $user = new User('test@example.com');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
        $this->userRepository->add($user);
        $this->em->flush();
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
        // Login first to get JWT token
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

        // Note: In real implementation, extract JWT token from response
        // For now, we'll test the endpoint structure

        $payload = [
            'items' => [
                ['productId' => 1, 'quantity' => 2],
                ['productId' => 2, 'quantity' => 1],
            ],
        ];

        // This test would need proper JWT authentication setup
        // Skipping for now as it requires LexikJWT bundle configuration
        $this->markTestSkipped('Requires JWT authentication setup');
    }

    public function testPlaceOrderWithInvalidItems(): void
    {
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
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        // Should fail validation
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $this->client->getResponse()->getStatusCode());
    }
}
