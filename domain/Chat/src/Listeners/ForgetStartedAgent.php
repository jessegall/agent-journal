<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\Support\StartedAgentCache;
use Domain\Core\Agents\Events\AgentLinked;

/**
 * Forgets that nobody started an agent once it got a parent, so its next step reaches whom it works for.
 */
final readonly class ForgetStartedAgent
{
    public function __construct(private StartedAgentCache $agents) {}

    /**
     * Forgets the agent that was linked.
     */
    public function handle(AgentLinked $linked): void
    {
        $this->agents->forget($linked->actorId);
    }
}
