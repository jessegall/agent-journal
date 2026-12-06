<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Bus\CommandTarget;
use Domain\Tasks\Models\Task;

/**
 * A command that acts on one task: the bus authorizes it on that task, read locked, and hands it to the handler. A
 * command of any domain implements it and uses ReadsTaskTarget.
 */
interface TaskTarget extends CommandTarget, TaskEntity
{
    public const string MODEL = Task::class;
}
