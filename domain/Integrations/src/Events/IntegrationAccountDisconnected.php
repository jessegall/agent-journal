<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An owner disconnected an account: the journal reads nothing more with it.
 */
final readonly class IntegrationAccountDisconnected implements IntegrationEvent
{
    public function __construct(public string $accountId) {}
}
