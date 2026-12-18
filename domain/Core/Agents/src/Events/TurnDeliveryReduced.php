<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A later turn took some messages of a waiting delivery, which keeps the rest.
 */
final readonly class TurnDeliveryReduced implements TurnDeliveryEvent
{
    public function __construct(
        public string $deliveryId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
