<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A waiting delivery was resumed, so its messages are handed over again.
 */
final readonly class TurnDeliveryResumed implements TurnDeliveryEvent
{
    public function __construct(
        public string $deliveryId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
