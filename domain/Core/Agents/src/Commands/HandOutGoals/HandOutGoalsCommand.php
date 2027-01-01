<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HandOutGoals;

use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Offers each of the agents that has nothing to do its next goal, on the queue.
 *
 * @extends AgentCommand<null>
 */
final readonly class HandOutGoalsCommand extends AgentCommand
{
    /**
     * @param  list<string>  $actorIds  the agents that may have a goal waiting
     */
    public function __construct(public array $actorIds) {}
}
