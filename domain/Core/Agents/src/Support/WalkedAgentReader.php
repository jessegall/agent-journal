<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\OpenRunReader;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads an agent and its open run once for all states of one walk. The next walk reads it again, as its driver, account
 * and parent can change, and what it may do depends on them.
 */
#[Scoped]
final readonly class WalkedAgentReader
{
    public function __construct(
        private CurrentWalk $walk,
        private DriverRunStore $runs,
        private OpenRunReader $openRuns,
    ) {}

    /**
     * The agent with the actor id; none for an actor that is no agent.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    public function agentOf(string $actorId): Option
    {
        return $this->walk->remember("agent:{$actorId}", static fn (): Option => self::read($actorId));
    }

    /**
     * Whether the agent with the actor id was given its work by another agent.
     */
    public function isAssigned(string $actorId): bool
    {
        return $this->walk->remember(
            "agent-is-assigned:{$actorId}",
            fn (): bool => $this->agentOf($actorId)->flatMap(self::assignmentOf(...))->isDefined(),
        );
    }

    /**
     * The run, also when it ended by now.
     *
     * @param  string  $runId
     * @return Option<DriverRunContract>
     */
    public function runOf(string $runId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::all()->only($runId));
    }

    /**
     * The open run of the actor; none while it has none.
     *
     * @param  string  $actorId
     * @return Option<DriverRunContract>
     */
    public function openRunOf(string $actorId): Option
    {
        return $this->openRuns->openRunOf($actorId);
    }

    /**
     * The work the agent was given; none when it was given none.
     *
     * @param  Agent  $agent
     * @return Option<AgentAssignment>
     */
    private static function assignmentOf(Agent $agent): Option
    {
        return $agent->findAssignment();
    }

    /**
     * The agent as it stands now.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    private static function read(string $actorId): Option
    {
        return Agent::query()->forActorId($actorId)->option();
    }
}
