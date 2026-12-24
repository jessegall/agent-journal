<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
        return $this->handedOutFrom($this->nextTasksOf($actorId), $actorId);
    }

    /**
     * The same task, read and locked as it is now, for the one that starts it.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function lockStartableBy(string $actorId): Option
    {
        return $this->handedOutFrom($this->nextTasksOf($actorId)->lockForUpdate(), $actorId);
    }

    /**
     * The task of its own the agent can go on with, also while its newest message names one of another agent.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function openTaskOf(string $actorId): Option
    {
        $tasks = $this->openTasksIn($this->nextTasksOf($actorId), $actorId);

        if ($tasks === []) {
            return new None();
        }

        return $this->firstFreeOf($tasks, $this->named->openTasksNamedTo($actorId));
    }

    /**
     * The open tasks the agent has where it works, the one to do first at the front.
     *
     * @param  string  $actorId
     * @return ModelQuery<Task>
     */
    private function nextTasksOf(string $actorId): ModelQuery
    {
        return Task::query()
            ->heldBy($actorId)
            ->workableIn($this->projects->projectOf($actorId))
            ->withStatuses(TaskStatus::Open)
            ->starting(TaskStart::ByItself)
            ->nextFirst()
            ->limit(self::TASKS_READ);
    }

    /**
     * The task of the query to hand the agent.
     *
     * @param  ModelQuery<Task>  $query
     * @param  string  $actorId
     * @return Option<Task>
     */
    private function handedOutFrom(ModelQuery $query, string $actorId): Option
    {
        $tasks = $this->openTasksIn($query, $actorId);

        if ($tasks === []) {
            return new None();
        }

        $named = $this->named->openTasksNamedTo($actorId);

        $isHeldElsewhere = Option::fromValue(array_first($named))
            ->filter(static fn (Task $task): bool => $task->holder_actor_id->select($actorId)->isEmpty())
            ->isDefined();

        if ($isHeldElsewhere) {
            return new None();
        }

        return $this->firstFreeOf($tasks, $named);
    }

    /**
     * The tasks of the query; none while the agent has one started.
     *
     * @param  ModelQuery<Task>  $query
     * @param  string  $actorId
     * @return list<Task>
     */
    private function openTasksIn(ModelQuery $query, string $actorId): array
    {
        if (Task::query()->heldBy($actorId)->withStatuses(TaskStatus::Started)->exists()) {
            return [];
        }

        return $query->get()->values()->all();
    }

    /**
     * The first of the tasks that nothing holds back, those a message names before the others.
     *
     * @param  list<Task>  $tasks
     * @param  list<Task>  $named
     * @return Option<Task>
     */
    private function firstFreeOf(array $tasks, array $named): Option
    {
        $taskIds = array_map(self::idOf(...), $tasks);
        $tasksById = array_combine($taskIds, $tasks);
        $namedIds = array_intersect(array_map(self::idOf(...), $named), $taskIds);

        foreach (array_unique([...$namedIds, ...$taskIds]) as $id) {
            if ($this->holds->isFree($tasksById[$id])) {
                return new Some($tasksById[$id]);
            }
        }

        return new None();
    }

    /**
     * The id of the task.
     */
    private static function idOf(Task $task): string
    {
        return $task->id;
    }
}
