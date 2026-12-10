<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EndTaskStartWait;

use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Ends the wait, in whichever project its task is.
 *
 * @deprecated
 */
final readonly class EndTaskStartWaitHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

    ) {}

    public function handle(EndTaskStartWaitCommand $command): void
    {
        $wait = $this->task->acrossProjects()->byId($command->taskId)->resolve()->getTaskStartWait($command->waitId);

        $wait->endWith($command->reason);
    }
}
