<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to a change an agent prepared.
 */
interface IntegrationChangeEvent extends BusMessage
{
    public string $changeId { get; }

    public string $actorId { get; }
}
