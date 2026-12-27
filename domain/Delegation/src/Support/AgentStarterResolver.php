<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentStarter;
use Domain\Core\Agents\Contracts\MachineAgentStarter;

/**
 * Finds where the child agents of an agent run when that is not in the journal's containers.
 */
final readonly class AgentStarterResolver
{
    public function __construct(private Journal $journal) {}

    /**
     * The runner that claims the child agents of the agent; none when they run in the journal's containers.
     *
     * @param  string  $parentActorId
     * @return Option<AgentStarter>
     */
    public function runnerForChildrenOf(string $parentActorId): Option
    {
        $runners = $this->journal->extensions()->implementing(AgentStarter::class)->make();

        $claiming = array_find(
            $runners,
            static fn (AgentStarter $runner): bool => $runner->startsFor($parentActorId),
        );

        return Option::fromValue($claiming);
    }

    /**
     * The provider of named machine starts, when that feature is on.
     *
     * @return Option<MachineAgentStarter>
     */
    public function machineStarter(): Option
    {
        $starters = $this->journal->extensions()->implementing(MachineAgentStarter::class)->make();

        return Option::fromArraysValue($starters, 0);
    }
}
