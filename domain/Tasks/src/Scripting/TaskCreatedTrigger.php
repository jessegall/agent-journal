<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\EventValues;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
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
#[SourceOf(TaskCreated::class, hasWords: false)]
#[ScriptBinding('tasks.created', 'Agent', 'User')]
#[WordOf(TasksDomain::class, 'TaskCreated', TaskCreatedPayload::class)]
final readonly class TaskCreatedTrigger implements EventValues, ScriptTrigger
{
    /**
     * {@inheritDoc}
     *
     * @param  TaskCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return Task::findById($occurrence->taskId)->map(TaskCreatedPayload::fromTask(...));
    }
}
