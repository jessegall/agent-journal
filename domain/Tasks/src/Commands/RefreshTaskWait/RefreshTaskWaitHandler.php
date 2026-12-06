<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskWait;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskStartWaitResolver;
use Domain\Tasks\Support\TaskGraphLock;

final readonly class RefreshTaskWaitHandler extends TaskCommandHandler
{
    /**
     * @param  TaskStartWaitResolver<TaskStartWait>  $wait
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskStartWaitResolver $wait,

        // ----------[ Dependencies ]----------

        private TaskGraphLock $lock,
        private TaskWaitRepository $waits,

    ) {}

    /**
     * Reviews the wait under the graph lock, whoever's change asked for it: it ends once its task is started or ended, and otherwise names
     * the prerequisites still unmet under a newer version.
     *
     * @throws ModelMissing
     */
    public function handle(RefreshTaskWaitCommand $command): void
    {
        $wait = $this->wait->forAnyoneWithId($command->waitId)->resolve();
        $task = $this->lock->lockForStart(TaskResolver::one($wait->task_id)->resolve());

        match (true) {
            $task->status === TaskStatus::Started => $wait->endWith(TaskStartWaitEnd::Started),
            $task->status->hasEnded() => $wait->endWith(TaskStartWaitEnd::TaskEnded),
            default => $wait->review($this->waits->waitsOf($task->id)->unmetTaskIds()),
        };
    }
}
