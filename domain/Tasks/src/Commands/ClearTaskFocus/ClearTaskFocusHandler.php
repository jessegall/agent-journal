<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use App\States\Contracts\Work\AgentFocusStore;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Task::class, [
    new IdScope(new EntryValue('command.taskId')),
])]

// ----------[ Class ]----------

final readonly class ClearTaskFocusHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AgentFocusStore $focuses,

    ) {}

    public function handle(ClearTaskFocusCommand $command): void
    {
        $this->focuses->clearFocus($command->dispatchedBy(), $this->task->resolve());
    }
}
