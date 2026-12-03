<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about connected accounts: every event of that subject implements it, so a listener typed on it listens to all.
 */
interface IntegrationEvent extends Event
{
    public string $accountId { get; }
}
