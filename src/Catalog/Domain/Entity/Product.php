<?php

namespace App\Catalog\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private string $sku;

    #[ORM\Column(type: 'string', length: 255)]
    private string $category;

    #[ORM\Column(type: 'integer')]
    private int $priceAmount;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'string', length: 32)]
    private string $status;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $stockQuantity;

    public function __construct(
        string $name,
        string $sku,
        string $category,
        Money $price,
        string $status = 'active',
        int $stockQuantity = 0
    )
    {
        if ($stockQuantity < 0) {
            throw new \InvalidArgumentException('Stock quantity cannot be negative.');
        }

        $this->name = $name;
        $this->sku = $sku;
        $this->category = $category;
        $this->priceAmount = $price->amount();
        $this->currency = $price->currency();
        $this->status = $status;
        $this->stockQuantity = $stockQuantity;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function price(): Money
    {
        return new Money($this->priceAmount, $this->currency);
    }

    public function status(): string
    {
        return $this->status;
    }

    public function stockQuantity(): int
    {
        return $this->stockQuantity;
    }

    public function hasAvailableStock(int $quantity): bool
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        return $this->stockQuantity >= $quantity;
    }

    public function reserveStock(int $quantity): void
    {
        if (!$this->hasAvailableStock($quantity)) {
            throw new \DomainException('Insufficient stock.');
        }

        $this->stockQuantity -= $quantity;
    }
}
