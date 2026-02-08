<?php

namespace App\Tests\Functional\API\Catalog;

use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

#[CoversNothing]
final class ListProductsControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private ProductRepositoryInterface $productRepository;
    private int $product1Id;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->productRepository = $container->get(ProductRepositoryInterface::class);

        $this->em->beginTransaction();

        // Create test products
        $product1 = new Product('Product 1', 'SKU-001', 'electronics', Money::fromFloat(100.00, 'USD'), 'active', 5);
        $product2 = new Product('Product 2', 'SKU-002', 'electronics', Money::fromFloat(200.00, 'USD'), 'active', 10);
        $product3 = new Product('Product 3', 'SKU-003', 'clothing', Money::fromFloat(50.00, 'USD'), 'active', 2);

        $this->em->persist($product1);
        $this->em->persist($product2);
        $this->em->persist($product3);
        $this->em->flush();

        $this->product1Id = $product1->id() ?? throw new \RuntimeException('Failed to create product 1 for test.');
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }

        parent::tearDown();
    }

    public function testListProductsReturnsAllActiveProducts(): void
    {
        $this->client->request('GET', '/api/v1/catalog/products');

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertGreaterThanOrEqual(3, count($response));
    }

    public function testListProductsFiltersByCategory(): void
    {
        $this->client->request('GET', '/api/v1/catalog/products?category=electronics');

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);

        foreach ($response as $product) {
            $this->assertEquals('electronics', $product['category']);
        }
    }

    public function testListProductsSupportsPagination(): void
    {
        $this->client->request('GET', '/api/v1/catalog/products?page=1&limit=2');

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($response);
        $this->assertLessThanOrEqual(2, count($response));
    }

    public function testGetProductByIdReturnsActiveProduct(): void
    {
        $this->client->request('GET', '/api/v1/catalog/products/'.$this->product1Id);

        $this->assertEquals(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $response = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($response);
        $this->assertSame($this->product1Id, $response['id']);
        $this->assertSame('SKU-001', $response['sku']);
        $this->assertArrayHasKey('stockQuantity', $response);
        $this->assertSame(5, $response['stockQuantity']);
    }

    public function testGetProductByIdReturnsNotFoundForUnknownProduct(): void
    {
        $this->client->request('GET', '/api/v1/catalog/products/999999');

        $this->assertEquals(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testGetProductByIdReturnsNotFoundForInactiveProduct(): void
    {
        $inactiveProduct = new Product('Inactive Product', 'SKU-INACTIVE', 'electronics', Money::fromFloat(10.00, 'USD'), 'inactive', 3);
        $this->em->persist($inactiveProduct);
        $this->em->flush();

        $inactiveProductId = $inactiveProduct->id() ?? throw new \RuntimeException('Failed to create inactive product.');

        $this->client->request('GET', '/api/v1/catalog/products/'.$inactiveProductId);

        $this->assertEquals(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }
}
