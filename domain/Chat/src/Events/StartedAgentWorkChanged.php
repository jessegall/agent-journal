<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A run on an assignment changed the progress shown in an originating chat.
 */
final readonly class StartedAgentWorkChanged implements StartedAgentWorkEvent
{
    public function __construct(public string $inboxId) {}
}
