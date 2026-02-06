<?php

namespace App\Shared\Infrastructure\Event;

use App\Shared\Domain\Bus\Event\DomainEventPublisherInterface;
use App\Shared\Domain\Event\DomainEvent;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessengerDomainEventPublisher implements DomainEventPublisherInterface
{
    public function __construct(
        private readonly MessageBusInterface $eventBus
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->eventBus->dispatch($event);
        }
    }
}
