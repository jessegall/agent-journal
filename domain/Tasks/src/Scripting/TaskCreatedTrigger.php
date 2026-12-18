<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Domain\Tasks\Dto\TaskCreatedPayload;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Models\Task;
use Override;

/**
 * A task that was created, for agents and users alike.
 */
final readonly class TaskCreatedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'TaskCreated';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return TaskCreated::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
            'User',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return TaskCreatedPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  TaskCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return Task::query()->whereKey($occurrence->taskId)->option()->map(TaskCreatedPayload::fromTask(...));
    }
}
