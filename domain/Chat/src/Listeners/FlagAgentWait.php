<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\Support\AgentWaitCache;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Agents\Events\AgentWaitStarted;

/**
 * Flags an agent as waiting, with what it waits for, until its wait ends.
 */
final readonly class FlagAgentWait
{
    public function __construct(private AgentWaitCache $waits) {}

    /**
     * Keeps the title of a wait that began, and forgets it when the wait ends.
     */
    public function handle(AgentWaitEvent $event): void
    {
        if ($event instanceof AgentWaitStarted) {
            $this->waits->put($event->actorId, $event->title);

            return;
        }

        $this->waits->forget($event->actorId);
    }
}
