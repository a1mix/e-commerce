<?php

namespace App\Order\Domain\Entity;

use App\Order\Domain\Event\OrderPlaced;
use App\Order\Domain\ValueObject\OrderId;
use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Order\Domain\ValueObject\OrderStatus;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'orders')]
class Order
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'integer')]
    private int $userId;

    #[ORM\Column(type: 'string', length: 32)]
    private string $status;

    #[ORM\Column(type: 'integer')]
    private int $totalAmount;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    /** @var DomainEvent[] */
    private array $recordedEvents = [];

    private function __construct(
        OrderId $id,
        int $userId,
        OrderStatus $status,
        OrderLineCollection $lines,
    ) {
        $this->id = $id->value();
        $this->userId = $userId;
        $this->status = $status->value();
        $total = $lines->totalAmount();
        $this->totalAmount = $total->amount();
        $this->currency = $total->currency();
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();

        /** @var OrderLine $line */
        foreach ($lines->all() as $line) {
            $this->items->add(
                new OrderItem(
                    $this,
                    $line->productId,
                    $line->quantity,
                    $line->unitPrice->amount(),
                    $line->unitPrice->currency()
                )
            );
        }
    }

    public static function place(OrderId $id, int $userId, OrderLineCollection $lines): self
    {
        $order = new self($id, $userId, OrderStatus::new(), $lines);

        $order->recordThat(
            new OrderPlaced(
                $id,
                $userId,
                new Money($order->totalAmount, $order->currency)
            )
        );

        return $order;
    }

    public function id(): OrderId
    {
        return OrderId::fromString($this->id);
    }

    /**
     * @return DomainEvent[]
     */
    public function pullDomainEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    private function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
