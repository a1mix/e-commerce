<?php

namespace App\Cart\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'cart_items')]
class CartItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private Cart $cart;

    #[ORM\Column(type: 'integer')]
    private int $productId;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'integer')]
    private int $unitPriceAmount;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(Cart $cart, int $productId, int $quantity, Money $unitPrice)
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        $this->cart = $cart;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPriceAmount = $unitPrice->amount();
        $this->currency = $unitPrice->currency();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return new Money($this->unitPriceAmount, $this->currency);
    }

    public function lineTotal(): Money
    {
        return new Money($this->unitPriceAmount * $this->quantity, $this->currency);
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function increaseQuantity(int $delta): void
    {
        if ($delta <= 0) {
            throw new \InvalidArgumentException('Quantity delta must be positive.');
        }

        $this->quantity += $delta;
    }

    public function changeQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        $this->quantity = $quantity;
    }

    public function refreshUnitPrice(Money $unitPrice): void
    {
        $this->unitPriceAmount = $unitPrice->amount();
        $this->currency = $unitPrice->currency();
    }
}
