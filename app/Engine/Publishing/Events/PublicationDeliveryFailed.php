<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

/**
 * The newest files could not be delivered to an agent, which keeps the version it used.
 */
final readonly class PublicationDeliveryFailed implements PublicationEvent
{
    public function __construct(public string $actorId, public int $requestNumber) {}
}
