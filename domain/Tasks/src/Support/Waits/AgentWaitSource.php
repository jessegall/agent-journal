<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskWaitTarget;
use Override;

/**
 * Lets a task wait for an agent to answer the one who waits, or for its work to be over.
 */
final readonly class AgentWaitSource implements TaskWaitSource
{
    public function __construct(private AgentsApi $agents, private ClosedWorkActorIds $closedWork) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'agent';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        $owner = $this->agents->findFirst(AgentFilters::forActors($actor->actorId()))
            ->flatMap(static fn (AgentContract $own): Option => $own->ownerActorId)
            ->getOrElse($actor->actorId());

        return $this->agents->findFirst(AgentFilters::all()->only($subjectId)->ownedBy($owner))
            ->map($this->targetFor(?, $actor));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        $targets = [];

        foreach ($this->agents->findMany(AgentFilters::forActors($subjectIds)) as $agent) {
            $targets[$agent->actorId] = $this->targetOf($agent, false);
        }

        return $targets;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new None();
    }

    /**
     * The agent as what the actor waits for, over when it reported on the newest work the actor gave it.
     */
    private function targetFor(AgentContract $agent, Actor $actor): TaskWaitTarget
    {
        $filters = AssignmentFilters::handedTo($agent->actorId)->givenBy($actor->actorId())->reported();

        return $this->targetOf($agent, $this->agents->findAssignments($filters)->isNotEmpty());
    }

    /**
     * The agent as what is waited for, named by its actor; over once it reported or its work is closed.
     */
    private function targetOf(AgentContract $agent, bool $hasReported): TaskWaitTarget
    {
        $closed = $this->agents->findMany(AgentFilters::forActors($agent->actorId), $this->closedWork);

        return new TaskWaitTarget(
            $agent->actorId,
            __('tasks.waits.agent.line', ['name' => $agent->name]),
            __('tasks.waits.agent.over', ['name' => $agent->name]),
            $hasReported || $closed !== [],
        );
    }
}
