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
 * Notifies the agents that get several tasks of the comments that were on them already.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TellWorkersOfComments implements Job
{
    /**
     * @param  list<string>  $taskIds
     */
    public function __construct(public array $taskIds) {}

    /**
     * Tells the agents working on the tasks about their existing comments.
     */
    public function handle(CommentsApi $comments): void
    {
        $records = array_map(self::recordOf(...), $this->taskIds);

        $comments->tellAgentsOf(...$records);
    }

    /**
     * The record of a task.
     */
    private static function recordOf(string $taskId): RecordReference
    {
        return RecordReference::to(Task::class, $taskId);
    }
}
