<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EndTaskStartWait;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Ends the wait, in whichever project its task is.
 */
final readonly class EndTaskStartWaitHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(TaskResolver::ACROSS_PROJECTS)]
        private TaskResolver $task,

    ) {}

    public function handle(EndTaskStartWaitCommand $command): void
    {
        $wait = $this->task->resolve()->getTaskStartWait($command->waitId);

        $wait->endWith($command->reason);
    }
}
