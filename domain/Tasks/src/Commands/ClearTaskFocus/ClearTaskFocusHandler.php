<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Concerns\MovesAgentFocus;
use Domain\Tasks\Contracts\TaskTargetHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * @deprecated
 */
final readonly class ClearTaskFocusHandler extends TaskCommandHandler implements TaskTargetHandler
{
    use MovesAgentFocus;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

    ) {}

    public function handle(ClearTaskFocusCommand $command): void
    {
        $this->clearAgentFocusOn($command->actor(), $this->task->byId($command->taskId)->resolve());
    }
}
