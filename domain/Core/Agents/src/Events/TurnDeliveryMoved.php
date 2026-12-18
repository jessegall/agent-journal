<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A delivery moved on to what the turn was seen to do with its messages.
 */
final readonly class TurnDeliveryMoved implements TurnDeliveryEvent
{
    public function __construct(
        public string $deliveryId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
