<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Support\Collection;

/**
 * Finds the one task an agent works on now, and those it has beside it.
 */
final readonly class TaskFocusReader
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * The task in focus: the one the agent started last, whatever its project, and else the next it can take; none for
     * an agent without either.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Option<Task>
     */
    public function focusOf(Actor $actor, Option $projectId = new None()): Option
    {
        $next = self::tasksOf($actor, TaskStatus::Open, $projectId)->nextFirst();

        return Option::fromValue($this->startedBy($actor)->first())->orElse($next->option());
    }

    /**
     * The tasks the agent works on, the one it started last first, as its state keeps them.
     *
     * @param  Actor  $actor
     * @return Collection<int, covariant Task>
     */
    public function startedBy(Actor $actor): Collection
    {
        $places = array_flip($this->startedIdsOf($actor));
        $started = Task::query()->heldBy($actor->actorId())->startedLastFirst()->get()->toBase();

        return $started->sortBy(static fn (Task $task): int => $places[$task->id] ?? count($places))->values();
    }

    /**
     * The tasks of the agent with the status beside the one in focus, the next to do first.
     *
     * @param  Actor  $actor
     * @param  TaskStatus  $status
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Collection<int, covariant Task>
     */
    public function tasksBeside(Actor $actor, TaskStatus $status, Option $projectId = new None()): Collection
    {
        $focusIds = $this->focusOf($actor, $projectId)->map(static fn (Task $task): string => $task->id);

        return self::tasksOf($actor, $status, $projectId)->whereKeyNot([...$focusIds])->nextFirst()->get()->toBase();
    }

    /**
     * The ids the state of the agent keeps; empty for one that has no state yet.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function startedIdsOf(Actor $actor): array
    {
        foreach ($this->frames->statesOf($actor) as $state) {
            if ($state instanceof TasksRootState) {
                return $state->startedTaskIds;
            }
        }

        return [];
    }

    /**
     * The tasks of the agent with the status, in its project or in none.
     *
     * @param  Actor  $actor
     * @param  TaskStatus  $status
     * @param  Option<string>  $projectId
     * @return ModelQuery<Task>
     */
    private static function tasksOf(Actor $actor, TaskStatus $status, Option $projectId = new None()): ModelQuery
    {
        return Task::query()->heldBy($actor->actorId())->notOfOtherProjects($projectId)->withStatuses($status);
    }
}
