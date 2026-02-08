<?php

namespace App\Tests\Functional\API\Catalog;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[CoversNothing]
final class CreateProductControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserRepositoryInterface $users;
    private ProductRepositoryInterface $products;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $this->client->disableReboot();

        $container = self::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->users = $container->get(UserRepositoryInterface::class);
        $this->products = $container->get(ProductRepositoryInterface::class);
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->beginTransaction();

        $this->createUser('user@example.com', 'password123', ['ROLE_USER']);
        $this->createUser('admin@example.com', 'password123', ['ROLE_ADMIN']);
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }

        parent::tearDown();
    }

    public function testCreateProductRequiresAuthentication(): void
    {
        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($this->validPayload())
        );

        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateProductRequiresAdminRole(): void
    {
        $token = $this->loginAndGetToken('user@example.com', 'password123');

        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($this->validPayload())
        );

        $this->assertEquals(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testAdminCanCreateProduct(): void
    {
        $token = $this->loginAndGetToken('admin@example.com', 'password123');

        $payload = $this->validPayload();
        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );

        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $product = $this->products->findOneBySku($payload['sku']);
        $this->assertNotNull($product);
        $this->assertSame($payload['name'], $product->getName());
        $this->assertSame($payload['category'], $product->getCategory());
        $this->assertSame($payload['stockQuantity'], $product->stockQuantity());
    }

    public function testAdminCannotCreateProductWithDuplicateSku(): void
    {
        $token = $this->loginAndGetToken('admin@example.com', 'password123');
        $payload = $this->validPayload();

        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );
        $this->assertEquals(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode($payload)
        );
        $this->assertEquals(Response::HTTP_CONFLICT, $this->client->getResponse()->getStatusCode());
    }

    public function testAdminCreateProductWithInvalidPayloadReturnsBadRequest(): void
    {
        $token = $this->loginAndGetToken('admin@example.com', 'password123');

        $this->client->request(
            'POST',
            '/api/v1/catalog/products',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_Authorization' => 'Bearer '.$token,
            ],
            json_encode([
                'name' => '',
                'sku' => 'BAD-SKU',
                'category' => 'electronics',
                'price' => -10,
                'currency' => 'US',
            ])
        );

        $this->assertEquals(Response::HTTP_BAD_REQUEST, $this->client->getResponse()->getStatusCode());
    }

    private function createUser(string $email, string $password, array $roles): void
    {
        $user = new User($email);
        $user->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->users->add($user);
        $this->em->flush();
    }

    private function loginAndGetToken(string $email, string $password): string
    {
        $this->client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => $email,
                'password' => $password,
            ])
        );

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        $loginData = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return (string) $loginData['token'];
    }

    /**
     * @return array{name:string,sku:string,category:string,price:float,currency:string,status:string,stockQuantity:int}
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Admin Product',
            'sku' => 'ADMIN-SKU-001',
            'category' => 'electronics',
            'price' => 149.99,
            'currency' => 'USD',
            'status' => 'active',
            'stockQuantity' => 15,
        ];
    }
}
