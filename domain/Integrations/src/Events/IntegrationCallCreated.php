<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An agent called an action of an integration.
 */
final readonly class IntegrationCallCreated implements IntegrationCallEvent
{
    public function __construct(public string $callId, public string $actorId, public string $accountId) {}
}
