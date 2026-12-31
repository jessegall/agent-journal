<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskPrioritySource;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;

/**
 * Reads the priorities other domains decide for tasks.
 */
#[Scoped]
final readonly class TaskPriorityReader
{
    public function __construct(
        private Journal $journal,
        private PageMemory $page,
    ) {}

    /**
     * The priority decided for each of the tasks that has one, by the task's id.
     *
     * @param  list<string>  $taskIds
     * @return array<string, DecidedPriority>
     */
    public function decidedFor(array $taskIds): array
    {
        return $this->page->rememberEach('task-priorities', $taskIds, $this->readFor(...));
    }

    /**
     * The decided priority of each task the list is keyed by.
     *
     * @param  Collection<string, mixed>  $byId
     * @return array<string, DecidedPriority>
     */
    public function decidedForKeys(Collection $byId): array
    {
        $ids = $byId->keys()->map(static fn (int|string $id): string => (string) $id)->values()->all();

        return $this->decidedFor($ids);
    }

    /**
     * Supplies each task with its decided priority, including when it has none.
     *
     * @param  Collection<int, covariant Task>  $tasks
     */
    public function load(Collection $tasks): void
    {
        $decided = $this->decidedFor($tasks->map(static fn (Task $task): string => $task->id)->values()->all());

        foreach ($tasks as $task) {
            $task->withDecidedPriority(Option::fromArraysValue($decided, $task->id));
        }
    }

    /**
     * The tasks with the highest priority that counts first, and of the same priority in the order they came.
     *
     * @param  Eloquent\Collection<int, Task>  $tasks
     * @return Eloquent\Collection<int, Task>
     */
    public function mostUrgentFirst(Eloquent\Collection $tasks): Eloquent\Collection
    {
        $this->load($tasks);

        return $tasks->sortByDesc(static fn (Task $task): int => $task->priorityThatCounts())->values();
    }

    /**
     * What the domains decide for the tasks, the first that decides a task winning.
     *
     * @param  list<string>  $taskIds
     * @return array<string, DecidedPriority>
     */
    private function readFor(array $taskIds): array
    {
        $decided = [];

        foreach ($this->journal->extensions()->implementing(TaskPrioritySource::class)->make() as $source) {
            $decided += $source->prioritiesOf($taskIds);
        }

        return $decided;
    }
}
