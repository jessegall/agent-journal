<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Contracts\TaskEndGuard;
use Domain\Tasks\Dto\TaskHold;

/**
 * What keeps a task from being done, from every domain that has something to say about it.
 */
final readonly class TaskEndHolds
{
    public function __construct(private Journal $journal) {}

    /**
     * What keeps the actor from marking the task done first; none when nothing does.
     *
     * @param  string  $taskId
     * @param  Actor  $actor
     * @return Option<TaskHold>
     */
    public function holdOf(string $taskId, Actor $actor): Option
    {
        foreach ($this->journal->extensions()->implementing(TaskEndGuard::class)->make() as $guard) {
            foreach ($guard->endHoldOf($taskId, $actor) as $hold) {
                return new Some($hold);
            }
        }

        return new None();
    }
}
