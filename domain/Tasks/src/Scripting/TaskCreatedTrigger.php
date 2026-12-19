<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Dto\TaskCreatedPayload;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * A task that was created, for agents and users alike.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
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
    public static function domain(): string
    {
        return TasksDomain::class;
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
        return ['Agent', 'User'];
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
