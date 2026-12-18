<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A later turn took every message of a waiting delivery, so it is gone.
 */
final readonly class TurnDeliveryDeleted implements TurnDeliveryEvent
{
    public function __construct(
        public string $deliveryId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
