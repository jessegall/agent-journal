<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck\Support;

use App\Processes\Dtos\PublishedResult;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('checkedByProcessRun', new Bind('runId', 'result')),
])]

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
