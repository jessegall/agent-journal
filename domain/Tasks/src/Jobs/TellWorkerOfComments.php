<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentsApi;
use Domain\Tasks\Models\Task;

/**
 * Notifies an agent that gets a task, or starts to work on it, of the comments that were on it already.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TellWorkerOfComments implements Job
{
    public function __construct(public string $taskId) {}

    /**
     * Tells the agents working on the task about its existing comments.
     */
    public function handle(CommentsApi $comments): void
    {
        $comments->tellAgentsOf(RecordReference::to(Task::class, $this->taskId));
    }
}
