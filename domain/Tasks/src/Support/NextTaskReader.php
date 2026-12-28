<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * The one rule for which task an agent takes next: with none started, the first one its newest message names, and else its
 * first open one that starts by itself, where it works and that nothing holds back.
 */
final readonly class NextTaskReader
{
    /**
     * How many of the agent's next tasks are looked at for one that nothing holds back.
     */
    private const int TASKS_READ = 50;

    public function __construct(
        private WorkingProjectReader $projects,
        private TaskStartHolds $holds,
        private NamedTaskReader $named,
    ) {}

    /**
     * The task the journal may hand the agent next; none while it has one started, when nothing is left for it where it
     * works, or while the first open task its newest message names is not its own.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function startableBy(string $actorId): Option
    {
        $taskIds = $this->nextTaskIdsOf($actorId);

        if ($taskIds === []) {
            return new None();
        }

        $named = $this->named->openTasksNamedTo($actorId);

        $isHeldElsewhere = Option::fromValue(array_first($named))
            ->filter(static fn (Task $task): bool => $task->holder_actor_id->select($actorId)->isEmpty())
            ->isDefined();

        if ($isHeldElsewhere) {
            return new None();
        }

        return $this->firstFreeOf($taskIds, $named);
    }

    /**
     * The task of its own the agent can go on with, also while its newest message names one of another agent.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function openTaskOf(string $actorId): Option
    {
        $taskIds = $this->nextTaskIdsOf($actorId);

        if ($taskIds === []) {
            return new None();
        }

        return $this->firstFreeOf($taskIds, $this->named->openTasksNamedTo($actorId));
    }

    /**
     * The ids of the open tasks the agent has where it works, the one to do first at the front; none while it has one
     * started.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function nextTaskIdsOf(string $actorId): array
    {
        if (Task::query()->heldBy($actorId)->withStatuses(TaskStatus::Started)->exists()) {
            return [];
        }

        return Task::query()
            ->heldBy($actorId)
            ->workableIn($this->projects->projectOf($actorId))
            ->withStatuses(TaskStatus::Open)
            ->starting(TaskStart::ByItself)
            ->nextFirst()
            ->limit(self::TASKS_READ)
            ->textsOf('id');
    }

    /**
     * The first of the tasks that nothing holds back, those a message names before the others.
     *
     * @param  list<string>  $taskIds
     * @param  list<Task>  $named
     * @return Option<Task>
     */
    private function firstFreeOf(array $taskIds, array $named): Option
    {
        $namedIds = array_map(static fn (Task $task): string => $task->id, $named);
        $inOrder = array_unique([...array_intersect($namedIds, $taskIds), ...$taskIds]);

        return Option::fromValue(array_find($inOrder, $this->holds->isFree(...)))->flatMap(Task::findById(...));
    }
}
