<?php

namespace App\Cart\Domain\Entity;

use App\Cart\Domain\Exception\CartItemNotFoundException;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'carts')]
class Cart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'integer', unique: true)]
    private int $userId;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, CartItem> */
    #[ORM\OneToMany(mappedBy: 'cart', targetEntity: CartItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    private function __construct(int $userId)
    {
        $now = new \DateTimeImmutable();

        $this->userId = $userId;
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->items = new ArrayCollection();
    }

    public static function createForUser(int $userId): self
    {
        return new self($userId);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * @return array<int, CartItem>
     */
    public function items(): array
    {
        return $this->items->toArray();
    }

    public function quantityForProduct(int $productId): int
    {
        foreach ($this->items as $item) {
            if ($item->productId() === $productId) {
                return $item->quantity();
            }
        }

        return 0;
    }

    public function itemById(int $itemId): ?CartItem
    {
        foreach ($this->items as $item) {
            if ($item->id() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    public function addItem(int $productId, int $quantity, Money $unitPrice): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        $this->assertCurrencyCompatibility($unitPrice->currency());

        foreach ($this->items as $item) {
            if ($item->productId() !== $productId) {
                continue;
            }

            $item->increaseQuantity($quantity);
            $item->refreshUnitPrice($unitPrice);
            $this->touch();

            return;
        }

        $this->items->add(new CartItem($this, $productId, $quantity, $unitPrice));
        $this->touch();
    }

    public function updateItemQuantity(int $itemId, int $quantity, Money $unitPrice): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        $item = $this->itemById($itemId);
        if (null === $item) {
            throw CartItemNotFoundException::withId($itemId);
        }

        $item->changeQuantity($quantity);
        $item->refreshUnitPrice($unitPrice);
        $this->touch();
    }

    public function removeItem(int $itemId): void
    {
        $item = $this->itemById($itemId);
        if (null === $item) {
            throw CartItemNotFoundException::withId($itemId);
        }

        $this->items->removeElement($item);
        $this->touch();
    }

    public function total(): ?Money
    {
        if ($this->items->isEmpty()) {
            return null;
        }

        $total = null;

        foreach ($this->items as $item) {
            $lineTotal = $item->lineTotal();
            $total = null === $total ? $lineTotal : $total->add($lineTotal);
        }

        return $total;
    }

    public function currency(): ?string
    {
        if ($this->items->isEmpty()) {
            return null;
        }

        /** @var CartItem|false $firstItem */
        $firstItem = $this->items->first();
        if (false === $firstItem) {
            return null;
        }

        return $firstItem->currency();
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function assertCurrencyCompatibility(string $currency): void
    {
        $existingCurrency = $this->currency();
        if (null !== $existingCurrency && $existingCurrency !== $currency) {
            throw new \DomainException('Cart can contain items with only one currency.');
        }
    }
}
