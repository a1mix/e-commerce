<?php

namespace App\Tests\Functional\API\Cart;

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
final class CartControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserRepositoryInterface $users;
    private UserPasswordHasherInterface $passwordHasher;
    private int $product1Id;
    private int $product2Id;
    private int $inactiveProductId;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $this->client->disableReboot();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->users = $container->get(UserRepositoryInterface::class);
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->beginTransaction();

        $user = new User('cart-user@example.com');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
        $this->users->add($user);

        $product1 = new Product('Cart Product 1', 'CART-SKU-001', 'electronics', Money::fromFloat(10.00, 'USD'), 'active', 5);
        $product2 = new Product('Cart Product 2', 'CART-SKU-002', 'electronics', Money::fromFloat(20.00, 'USD'), 'active', 10);
        $inactiveProduct = new Product('Inactive Product', 'CART-SKU-003', 'electronics', Money::fromFloat(15.00, 'USD'), 'inactive', 10);

        $this->em->persist($product1);
        $this->em->persist($product2);
        $this->em->persist($inactiveProduct);
        $this->em->flush();

        $this->product1Id = $product1->id() ?? throw new \RuntimeException('Failed to create active product #1.');
        $this->product2Id = $product2->id() ?? throw new \RuntimeException('Failed to create active product #2.');
        $this->inactiveProductId = $inactiveProduct->id() ?? throw new \RuntimeException('Failed to create inactive product.');
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }

        parent::tearDown();
    }

    public function testGetCartRequiresAuthentication(): void
    {
        $this->client->request('GET', '/api/v1/cart');

        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testGetCartReturnsEmptyStateForAuthenticatedUser(): void
    {
        $token = $this->loginAndGetToken();

        $this->client->request(
            'GET',
            '/api/v1/cart',
            [],
            [],
            ['HTTP_Authorization' => 'Bearer '.$token]
        );

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($response);
        $this->assertSame([], $response['items']);
        $this->assertSame(0.0, (float) $response['total']);
        $this->assertNull($response['currency']);
    }

    public function testAddCartItemCreatesCartAndReturnsUpdatedState(): void
    {
        $token = $this->loginAndGetToken();

        $this->client->request(
            'POST',
            '/api/v1/cart/items',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode([
                'productId' => $this->product1Id,
                'quantity' => 2,
            ])
        );

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($response);
        $this->assertCount(1, $response['items']);
        $this->assertSame($this->product1Id, $response['items'][0]['productId']);
        $this->assertSame(2, $response['items'][0]['quantity']);
        $this->assertSame(20.0, (float) $response['total']);
        $this->assertSame('USD', $response['currency']);
    }

    public function testAddSameProductMergesQuantityInSingleItem(): void
    {
        $token = $this->loginAndGetToken();

        $this->addItemToCart($token, $this->product1Id, 2);
        $this->addItemToCart($token, $this->product1Id, 3);

        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());
        $this->assertCount(1, $response['items']);
        $this->assertSame(5, $response['items'][0]['quantity']);
        $this->assertSame(50.0, (float) $response['total']);
    }

    public function testAddCartItemRejectsInactiveProduct(): void
    {
        $token = $this->loginAndGetToken();

        $this->addItemToCart($token, $this->inactiveProductId, 1);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateCartItemQuantity(): void
    {
        $token = $this->loginAndGetToken();

        $this->addItemToCart($token, $this->product2Id, 1);
        $added = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $itemId = $added['items'][0]['itemId'];

        $this->client->request(
            'PATCH',
            '/api/v1/cart/items/'.$itemId,
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode(['quantity' => 4])
        );

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(4, $response['items'][0]['quantity']);
        $this->assertSame(80.0, (float) $response['total']);
    }

    public function testDeleteCartItemRemovesItFromCart(): void
    {
        $token = $this->loginAndGetToken();

        $this->addItemToCart($token, $this->product1Id, 1);
        $added = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $itemId = $added['items'][0]['itemId'];

        $this->client->request(
            'DELETE',
            '/api/v1/cart/items/'.$itemId,
            [],
            [],
            ['HTTP_Authorization' => 'Bearer '.$token]
        );

        $this->assertEquals(Response::HTTP_NO_CONTENT, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'GET',
            '/api/v1/cart',
            [],
            [],
            ['HTTP_Authorization' => 'Bearer '.$token]
        );
        $cart = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([], $cart['items']);
        $this->assertSame(0.0, (float) $cart['total']);
        $this->assertNull($cart['currency']);
    }

    public function testCannotAddMoreItemsThanAvailableStock(): void
    {
        $token = $this->loginAndGetToken();

        $this->addItemToCart($token, $this->product1Id, 5);
        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->addItemToCart($token, $this->product1Id, 1);
        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    private function addItemToCart(string $token, int $productId, int $quantity): void
    {
        $this->client->request(
            'POST',
            '/api/v1/cart/items',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode([
                'productId' => $productId,
                'quantity' => $quantity,
            ])
        );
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
                'email' => 'cart-user@example.com',
                'password' => 'password123',
            ])
        );

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $loginData = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('token', $loginData);
        $this->assertNotEmpty($loginData['token']);

        return (string) $loginData['token'];
    }
}
