<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskDependency;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskDependencyRepository;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\TaskGraphLock;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Task::class, new PredicateScope('hasStartWaitForReview', new Bind('waitId')))]

final readonly class RefreshTaskDependencyHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskGraphLock $lock,
        private TaskDependencyRepository $waits,

    ) {}

    /**
     * Reviews the wait under the graph lock, whoever's change asked for it: it ends once its task is started or ended, and otherwise names
     * the prerequisites still unmet under a newer version.
     *
     * @throws ModelMissing
     */
    public function handle(RefreshTaskDependencyCommand $command): void
    {
        $found = $this->task->resolve();

        $waitId = $command->waitId;

        $missing = ModelMissing::for(TaskStartWait::class, $waitId);

        if ($found->isEmpty()) {
            throw $missing;
        }

        $task = $this->lock->lockForStart($found->get());
        $wait = $task->startWaitForReview($waitId)->getOrThrow($missing);

        match (true) {
            $task->status === TaskStatus::Started => $wait->endWith(TaskStartWaitEnd::Started),
            $task->status->hasEnded() => $wait->endWith(TaskStartWaitEnd::TaskEnded),
            default => $wait->review($this->waits->waitsOf($task->id)->unmetTaskIds()),
        };
    }
}
