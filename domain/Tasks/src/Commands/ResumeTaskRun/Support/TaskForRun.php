<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun\Support;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\ResumeTaskRun\ResumeTaskRunCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Task::class, new PredicateScope('hasRun', new Bind('runId')))]

/**
 * Reads and locks the task for authorization of a run the command names.
 */
final readonly class TaskForRun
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
     * @return Option<Task>
     *
     * @throws ModelMissing
     */
    public function resolve(ResumeTaskRunCommand $command): Option
    {
        $task = $this->task->resolve();

        if ($task->isEmpty()) {
            throw ModelMissing::for(TaskRun::class, $command->runId);
        }

        return $task;
    }
}
