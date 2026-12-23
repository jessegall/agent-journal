<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * An agent requested addresses, or joined a request of another agent for the same ones.
 */
final readonly class AddressesRequested implements AddressRequestEvent
{
    public function __construct(public string $requestId, public string $actorId) {}
}
