<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Overview\ShortList;
use App\Engine\States\Contracts\CurrentWalk;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Finds the one task an agent works on now, and those it has beside it.
 */
#[Scoped]
final readonly class TaskFocusReader
{
    /**
     * The most started tasks a first look gives: the one in focus and a whole list of the overview beside it.
     */
    public const int FIRST_LIMIT = ShortList::LIMIT + 1;

    public function __construct(private KnownFrameReader $frames, private CurrentWalk $walk) {}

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
        $started = $this->firstStartedBy($actor);

        if ($started->isNotEmpty()) {
            return Option::fromValue($started->first());
        }

        return $this->walk->remember(
            "next-task:{$actor->actorId()}:{$projectId->getOrElse('none')}",
            static fn (): Option => self::tasksOf($actor, [TaskStatus::Open], $projectId)->nextFirst()->option(),
        );
    }

    /**
     * The task in focus of each of the actors that works on one, by its actor id, the newest focus first.
     *
     * @param  list<string>  $actorIds
     * @return Collection<string, covariant Task>
     */
    public function focusOfEach(array $actorIds): Collection
    {
        if ($actorIds === []) {
            return new Collection();
        }

        $states = $this->frames->heldBy(TasksRootState::class, $actorIds);

        return Task::query()->heldBy(...$actorIds)->startedLastFirst()->forFocus()->get()->toBase()
            ->groupBy(static fn (Task $task): string => $task->holder_actor_id->get())
            ->map(self::focusedTaskOf(?, ?, $states))
            ->sortByDesc(static fn (Task $task): array => [$task->started_at->getOrElse('0'), $task->number]);
    }

    /**
     * The task of one holder that its state names first, and else the one started last.
     *
     * @param  Collection<int, Task>  $held  the one started last first
     * @param  list<string>  $keptIds
     * @return Task
     */
    private static function firstOfKept(Collection $held, array $keptIds): Task
    {
        $places = array_flip($keptIds);

        return $held->sortBy(static fn (Task $task): int => $places[$task->id] ?? count($places))->firstOrFail();
    }

    /**
     * The tasks the agent works on, the one it started last first, as its state keeps them.
     *
     * @param  Actor  $actor
     * @return Collection<int, covariant Task>
     */
    public function startedBy(Actor $actor): Collection
    {
        return $this->walk->remember(
            "started-tasks:{$actor->actorId()}",
            fn (): Collection => $this->readStartedBy($actor),
        );
    }

    /**
     * The first of the tasks the agent works on: the one in focus and as many as a list of the overview names.
     *
     * @param  Actor  $actor
     * @return Collection<int, covariant Task>
     */
    public function firstStartedBy(Actor $actor): Collection
    {
        return $this->walk->remember(
            "first-started-tasks:{$actor->actorId()}",
            fn (): Collection => $this->startedQueryOf($actor)->limit(self::FIRST_LIMIT)->get()->toBase(),
        );
    }

    /**
     * The query of the tasks the agent works on, in the order its state keeps them.
     *
     * @param  Actor  $actor
     * @return ModelQuery<Task>
     */
    public function startedQueryOf(Actor $actor): ModelQuery
    {
        return Task::query()->heldBy($actor->actorId())->startedInOrderOf($this->startedIdsOf($actor));
    }

    /**
     * Every task the agent works on, read in parts when there are more than its first.
     *
     * @param  Actor  $actor
     * @return Collection<int, covariant Task>
     */
    private function readStartedBy(Actor $actor): Collection
    {
        $first = $this->firstStartedBy($actor);

        if ($first->count() < self::FIRST_LIMIT) {
            return $first;
        }

        return $this->startedQueryOf($actor)->orderBy('id')->inParts()->collect();
    }

    /**
     * The tasks in the order the state of the agent keeps them, the rest after those in the order they came.
     *
     * @param  Actor  $actor
     * @param  Collection<array-key, covariant Task>  $tasks
     * @return Collection<int, covariant Task>
     */
    public function inFocusOrder(Actor $actor, Collection $tasks): Collection
    {
        $places = array_flip($this->startedIdsOf($actor));

        return $tasks->sortBy(static fn (Task $task): int => $places[$task->id] ?? count($places))->values();
    }

    /**
     * The tasks of the agent with one of the statuses beside the one in focus: those of the first status first, and of
     * each the next to do first.
     *
     * @param  Actor  $actor
     * @param  non-empty-list<TaskStatus>  $statuses
     * @param  Option<string>  $projectId  the project the agent works in
     * @return ModelQuery<Task>
     */
    public function tasksBeside(Actor $actor, array $statuses, Option $projectId = new None()): ModelQuery
    {
        $focusIds = $this->focusOf($actor, $projectId)->map(static fn (Task $task): string => $task->id);

        return self::tasksOf($actor, $statuses, $projectId)
            ->whereKeyNot([...$focusIds])
            ->inOrderOf('status', $statuses)
            ->nextFirst();
    }

    /**
     * The ids the state of the agent keeps; empty for one that has no state yet.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function startedIdsOf(Actor $actor): array
    {
        foreach ($this->frames->heldBy(TasksRootState::class, [$actor->actorId()]) as $state) {
            return $state->startedTaskIds;
        }

        return [];
    }

    /**
     * The tasks of the agent with one of the statuses, in its project or in none.
     *
     * @param  Actor  $actor
     * @param  non-empty-list<TaskStatus>  $statuses
     * @param  Option<string>  $projectId
     * @return ModelQuery<Task>
     */
    private static function tasksOf(Actor $actor, array $statuses, Option $projectId = new None()): ModelQuery
    {
        return Task::query()->heldBy($actor->actorId())->notOfOtherProjects($projectId)->withStatuses(...$statuses);
    }

    /**
     * The task the holder is on, by what its state has started.
     *
     * @param  Collection<int, Task>  $held
     * @param  string  $actorId
     * @param  array<string, TasksRootState>  $states
     * @return Task
     */
    private static function focusedTaskOf(Collection $held, string $actorId, array $states): Task
    {
        $startedIds = Option::fromArraysValue($states, $actorId)
            ->map(static fn (TasksRootState $state): array => $state->startedTaskIds)
            ->getOrElse([]);

        return self::firstOfKept($held, $startedIds);
    }
}
