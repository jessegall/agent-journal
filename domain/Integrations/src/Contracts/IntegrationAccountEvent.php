<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Events\IntegrationEvent;

/**
 * A fact about a connected account: every event of that subject implements it, so a listener typed on it listens to
 * all.
 */
interface IntegrationAccountEvent extends IntegrationEvent
{
    public string $accountId { get; }
}
