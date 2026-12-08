<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck\Support;

use App\Processes\Dtos\PublishedResult;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

/**
 * Reads the check of a published result through its locked task.
 */
final readonly class TaskForResult
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        #[Scoped(TaskResolver::ACROSS_PROJECTS, TaskResolver::CHECKED_BY_PROCESS_RUN, runId: new Bind('runId', 'result'))]
        private TaskResolver $task,

    ) {}

    /**
     * @return Option<TaskCheck>
     */
    public function checkOf(PublishedResult $result): Option
    {
        $task = $this->task->resolve();

        return $task->flatMap(static fn (Task $task) => $task->checkOfProcessRun($result->runId));
    }
}
