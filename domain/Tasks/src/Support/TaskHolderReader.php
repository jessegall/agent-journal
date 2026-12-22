<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\ModelQuery;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Filters\WhoseTasks;
use Domain\Tasks\Models\Task;

/**
 * Finds tasks by who has them, as seen by one actor: its own, those of its subagents, those of the
 * project it works in, or all others.
 */
final readonly class TaskHolderReader
{
    public function __construct(private AgentsApi $agents, private WorkingProjectReader $projects) {}

    /**
     * The tasks of those the actor requests.
     *
     * @param  string  $actorId
     * @param  WhoseTasks  $whose
     * @return ModelQuery<Task>
     */
    public function tasksFor(string $actorId, WhoseTasks $whose): ModelQuery
    {
        return match ($whose) {
            WhoseTasks::Own => Task::query()->heldBy(...$this->actorAndSubagents($actorId)),
            WhoseTasks::Subagents => Task::query()->heldBy(...$this->actorIdsOf(AgentFilters::below($actorId))),
            WhoseTasks::Project => Task::query()->whereIn('project_id', [...$this->projects->projectOf($actorId)]),
            WhoseTasks::Others => Task::query()->notHeldBy(
                $actorId,
                ...$this->actorIdsOf(AgentFilters::below($actorId)),
            ),
        };
    }

    /**
     * The actor and every subagent below it, whose tasks all stand in the actor's own list.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorAndSubagents(string $actorId): array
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
        return $this->agents->findMany($filters)
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();
    }
}
