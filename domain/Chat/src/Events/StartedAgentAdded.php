<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A child agent an originating chat shows was started.
 */
final readonly class StartedAgentAdded implements StartedAgentAddedEvent
{
    public function __construct(public string $inboxId) {}
}
