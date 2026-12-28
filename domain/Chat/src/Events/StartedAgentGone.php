<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A child agent an originating chat shows was deleted.
 */
final readonly class StartedAgentGone implements StartedAgentGoneEvent
{
    public function __construct(public string $inboxId) {}
}
