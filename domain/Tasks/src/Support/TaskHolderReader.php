<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\ModelQuery;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * Finds tasks by who has them, as seen by one actor: those of its child agents, and of the agent that started it.
 */
final readonly class TaskHolderReader
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The tasks of the child agents below the actor.
     *
     * @param  string  $actorId
     * @return ModelQuery<Task>
     */
    public function tasksBelow(string $actorId): ModelQuery
    {
        return Task::query()->heldBy(...$this->actorIdsOf(AgentFilters::below($actorId)));
    }

    /**
     * The actor and every child agent below it, whose tasks all stand in the actor's own list.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorAndChildren(string $actorId): array
    {
        return [$actorId, ...$this->actorIdsOf(AgentFilters::below($actorId))];
    }

    /**
     * What the agent that started the actor works on now, the lowest number first.
     *
     * @param  string  $actorId
     * @return ModelQuery<Task>
     */
    public function startedByParentOf(string $actorId): ModelQuery
    {
        return Task::query()
            ->heldBy(...$this->actorIdsOf(AgentFilters::parentOf($actorId)))
            ->withStatuses(TaskStatus::Started)
            ->lowestNumberFirst();
    }

    /**
     * The actors the agents are.
     *
     * @param  AgentFilters  $filters
     * @return list<string>
     */
    private function actorIdsOf(AgentFilters $filters): array
    {
        return $this->agents->findMany($filters, new ActorIds());
    }
}
