<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;

/**
 * Whether another domain holds a task back, checked before work on it starts.
 */
final readonly class TaskStartHolds
{
    public function __construct(private Journal $journal) {}

    /**
     * Refuses to start a task that is held back, with the reason.
     */
    public function assertMayStart(Task $task): void
    {
        foreach ($this->holdOf($task) as $reason) {
            throw TaskRefused::heldBack($reason);
        }
    }

    /**
     * Whether nothing holds the task back.
     */
    public function isFree(Task $task): bool
    {
        return $this->holdOf($task)->isEmpty();
    }

    /**
     * The first reason that holds the task back; none when nothing does.
     *
     * @param  Task  $task
     * @return Option<string>
     */
    private function holdOf(Task $task): Option
    {
        foreach ($this->journal->extensions()->implementing(TaskStartGuard::class)->make() as $guard) {
            foreach ($guard->holdOf($task->id) as $reason) {
                return Option::fromValue($reason);
            }
        }

        return new None();
    }
}
