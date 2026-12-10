<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BlockTask;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

final readonly class BlockTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

    ) {}

    /**
     * Under the task's lock: only the current run of a started task blocks; a blocked task is not blocked again and an
     * older run is refused, the newer run left as it is.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskChangedSinceRead
     */
    public function handle(BlockTaskCommand $command): void
    {
        $task = $this->task->resolve();

        $this->assertCurrentTaskRun($task, $command->runNumber);
        $task->block($command->reason);
    }
}
