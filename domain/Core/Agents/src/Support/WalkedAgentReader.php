<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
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
final class WalkedAgentReader
{
    /**
     * The agents read in the walk, by actor id.
     *
     * @var array<string, Option<Agent>>
     */
    private array $agents = [];

    /**
     * The open runs read in the walk, by actor id.
     *
     * @var array<string, Option<DriverRunContract>>
     */
    private array $runs = [];

    /**
     * Whether each agent was given work by another, by actor id.
     *
     * @var array<string, bool>
     */
    private array $assigned = [];

    /**
     * The number of the walk they were read in.
     *
     * @var Option<int>
     */
    private Option $walkNumber;

    public function __construct(private readonly CurrentWalk $walk, private readonly DriverRunStore $store)
    {
        $this->walkNumber = new None();
    }

    /**
     * The agent with the actor id; none for an actor that is no agent.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    public function agentOf(string $actorId): Option
    {
        $this->forgetEarlierWalk();

        return $this->agents[$actorId] ??= self::read($actorId);
    }

    /**
     * Whether the agent with the actor id was given its work by another agent.
     */
    public function isAssigned(string $actorId): bool
    {
        $agent = $this->agentOf($actorId);

        return $this->assigned[$actorId] ??= $agent->flatMap(self::assignmentOf(...))->isDefined();
    }

    /**
     * The run, also when it ended by now.
     *
     * @param  string  $runId
     * @return Option<DriverRunContract>
     */
    public function runOf(string $runId): Option
    {
        return $this->store->findFirst(DriverRunFilters::all()->only($runId));
    }

    /**
     * The open run of the actor; none while it has none.
     *
     * @param  string  $actorId
     * @return Option<DriverRunContract>
     */
    public function openRunOf(string $actorId): Option
    {
        $this->forgetEarlierWalk();

        $filters = DriverRunFilters::byActors($actorId)->open()->withMachineRun();

        return $this->runs[$actorId] ??= $this->store->findFirst($filters);
    }

    /**
     * Lets go of what was read in another walk, and between walks of everything.
     */
    private function forgetEarlierWalk(): void
    {
        $number = $this->walk->number();

        if ($number->isDefined() && $number->isSameAs($this->walkNumber)) {
            return;
        }

        $this->agents = [];
        $this->runs = [];
        $this->assigned = [];
        $this->walkNumber = $number;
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
