<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * The one rule for which task an agent takes next: with none started, its first open one where it works that starts
 * by itself and nothing holds back.
 */
final readonly class NextTaskReader
{
    /**
     * How many of the agent's next tasks are looked at for one that nothing holds back.
     */
    private const int TASKS_READ = 50;

    public function __construct(private WorkingProjectReader $projects, private TaskStartHolds $holds) {}

    /**
     * The task the agent can start next; none while it has one started, or when nothing is left for it where it works.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function startableBy(string $actorId): Option
    {
        return $this->firstFreeFor($actorId, $this->nextTasksOf($actorId));
    }

    /**
     * The same task, read and locked as it is now, for the one that starts it.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function lockStartableBy(string $actorId): Option
    {
        return $this->firstFreeFor($actorId, $this->nextTasksOf($actorId)->lockForUpdate());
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
     * The first of the tasks that nothing holds back; none while the agent has one started.
     *
     * @param  string  $actorId
     * @param  ModelQuery<Task>  $tasks
     * @return Option<Task>
     */
    private function firstFreeFor(string $actorId, ModelQuery $tasks): Option
    {
        if (Task::query()->heldBy($actorId)->withStatuses(TaskStatus::Started)->exists()) {
            return new None();
        }

        $free = $tasks->get()->first($this->holds->isFree(...));

        return Option::fromValue($free);
    }
}
