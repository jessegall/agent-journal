<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskDependency;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('hasStartWait', new Bind('waitId'), new Bind('actor')),
])]

final readonly class AbandonTaskDependencyHandler extends TaskCommandHandler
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
     * Ends the caller's own wait. Dropping it again keeps its first reason for ending.
     *
     * @throws ModelMissing
     */
    public function handle(AbandonTaskDependencyCommand $command): void
    {
        $task = $this->task->resolve();
        $missing = ModelMissing::for(TaskStartWait::class, $command->waitId);

        if ($task->isEmpty()) {
            throw $missing;
        }

        $wait = $task->get()->startWaitOwnedBy($command->waitId, $command->actor())->getOrThrow($missing);
        $wait->endWith(TaskStartWaitEnd::Abandoned);
    }
}
