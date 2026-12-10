<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\TransactionResultListener;
use App\Bus\Results\AfterCommit;
use Domain\Tasks\Events\TaskStartCommitted;
use Domain\Tasks\Events\TaskStarted;

/**
 * Stages the page signal of a task's start for release after the commit, so the tasks list and the task's reader
 * read it again, in a plan or not; a start that rolls back sends nothing.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class AnnounceTaskStart implements TransactionResultListener
{
    use InteractsWithBus;

    public function handle(TaskStarted $event): AfterCommit
    {
        return $this->afterCommit(new TaskStartCommitted($event->taskId));
    }
}
