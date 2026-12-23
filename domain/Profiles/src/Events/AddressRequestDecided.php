<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A user allowed or refused the addresses agents requested.
 */
final readonly class AddressRequestDecided implements AddressRequestEvent
{
    /**
     * @param  string  $requestId
     * @param  list<string>  $recipientActorIds  the agents that requested them
     */
    public function __construct(public string $requestId, public array $recipientActorIds) {}
}
