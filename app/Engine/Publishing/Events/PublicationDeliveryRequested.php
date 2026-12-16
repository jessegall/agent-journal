<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

/**
 * A user requested the newest files to be delivered to an agent.
 */
final readonly class PublicationDeliveryRequested implements PublicationEvent
{
    public function __construct(public string $actorId, public int $requestNumber) {}
}
