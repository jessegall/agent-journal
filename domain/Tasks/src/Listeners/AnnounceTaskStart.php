<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Attributes\Listeners\InCommandTransaction;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\TransactionAnswerListener;
use Domain\Tasks\Events\TaskStartCommitted;
use Domain\Tasks\Events\TaskStarted;
use Generator;

/**
 * Stages the page signal of a task's start for release after the commit, so the tasks list and the task's reader
 * read it again, in a plan or not; a start that rolls back sends nothing.
 */
#[InCommandTransaction]
final readonly class AnnounceTaskStart implements TransactionAnswerListener
{
    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(TaskStarted $event): Generator
    {
        yield new AfterCommit(new TaskStartCommitted($event->taskId));
    }
}
