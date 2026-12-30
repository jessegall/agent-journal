<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether another domain holds a task back, checked before work on it starts.
 */
#[Scoped]
final readonly class TaskStartHolds
{
    public function __construct(private Journal $journal) {}

    /**
     * Refuses to start a task that is held back, with the reason.
     */
    public function assertMayStart(Task $task): void
    {
        foreach ($this->holdOf($task->id) as $hold) {
            throw TaskRefused::heldBack($hold);
        }
    }

    /**
     * The given task ids that nothing holds back, in their original order.
     *
     * @param  list<string>  $taskIds
     * @return list<string>
     */
    public function freeIds(array $taskIds): array
    {
        $free = $taskIds;

        foreach ($this->journal->extensions()->implementing(TaskStartGuard::class)->make() as $guard) {
            $free = array_values(array_diff($free, $guard->heldIds($free)));

            if ($free === []) {
                break;
            }
        }

        return $free;
    }

    /**
     * What holds the task back first; none when nothing does.
     *
     * @param  string  $taskId
     * @return Option<TaskHold>
     */
    public function holdOf(string $taskId): Option
    {
        foreach ($this->journal->extensions()->implementing(TaskStartGuard::class)->make() as $guard) {
            foreach ($guard->holdOf($taskId) as $hold) {
                return new Some($hold);
            }
        }

        return new None();
    }
}
