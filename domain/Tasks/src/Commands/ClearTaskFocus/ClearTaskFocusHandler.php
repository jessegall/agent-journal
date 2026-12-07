<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use App\States\Contracts\Work\AgentFocusStore;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskTargetHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

final readonly class ClearTaskFocusHandler extends TaskCommandHandler implements TaskTargetHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AgentFocusStore $focuses,

    ) {}

    public function handle(ClearTaskFocusCommand $command): void
    {
        $this->focuses->clearFocus($command->actor(), $this->task->resolve());
    }
}
