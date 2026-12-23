<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentsApi;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Models\Task;

/**
 * Notifies an agent that gets a task, or starts to work on it, of the comments that were on it already.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TellWorkerOfComments
{
    public function __construct(private CommentsApi $comments) {}

    /**
     * Having the task or a first line in its log makes it one of those that work on it.
     */
    public function handle(TaskHolderChanged|TaskLogCreated $begun): void
    {
        $this->comments->tellAgentsOf(RecordReference::to(Task::class, $begun->taskId));
    }
}
