<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskDependency;

use App\Bus\Attributes\Atomic;
use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Tasks\Commands\EndTaskStartWait\EndTaskStartWaitCommand;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;
use PhpOption\Option;

#[Atomic]
final readonly class AbandonTaskDependencyHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Lock, Scoped(TaskResolver::ACROSS_PROJECTS)]
        private TaskResolver $task,

    ) {}

    /**
     * Ends the caller's own wait. Dropping it again keeps its first reason for ending.
     *
     * @throws ModelMissing
     */
    /**
     * @return Generator<int, EndTaskStartWaitCommand, mixed, void>
     */
    public function handle(AbandonTaskDependencyCommand $command): Generator
    {
        $task = $this->task->resolve();

        $waitId = $command->waitId;

        $missing = ModelMissing::for(TaskStartWait::class, $waitId);

        if ($task->isEmpty()) {
            throw $missing;
        }

        $wait = $task->get()->startWaitOwnedBy($waitId, $command->actor())->getOrThrow($missing);

        yield new EndTaskStartWaitCommand($wait->task_id, $wait->id, TaskStartWaitEnd::Abandoned);
    }
}
