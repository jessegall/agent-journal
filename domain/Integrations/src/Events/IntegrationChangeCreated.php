<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An agent prepared a change that waits for the owner of the integration.
 */
final readonly class IntegrationChangeCreated implements IntegrationChangeEvent
{
    public function __construct(public string $changeId, public string $actorId) {}
}
