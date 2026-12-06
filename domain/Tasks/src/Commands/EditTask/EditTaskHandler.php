<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EditTask;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskRevisionChanged;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Task::class, [
    new IdScope(new EntryValue('command.taskId')),
])]

// ----------[ Class ]----------

final readonly class EditTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private TaskResolver $task,

    ) {}

    /**
     * @throws TaskMissing
     * @throws TaskRevisionChanged
     */
    public function handle(EditTaskCommand $command): int
    {
        $task = $this->task->resolve();

        if ($task->revision !== $command->expectedRevision) {
            throw TaskRevisionChanged::for($task->number, $command->expectedRevision, $task->revision);
        }

        $task->describe($command->title ?? $task->title, $command->brief ?? $task->brief);

        return $task->revision;
    }
}
