<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CountPhaseTaskProgress;

use App\Bus\Attributes\HandledBy;
use Domain\Plans\PlanCommand;
use Domain\Tasks\Enums\TaskStatus;

/**
 * Moves the task tallies of the phase holding a task, and of its plan, from the state the task left to the one it
 * entered. Only the listener of task state changes runs it.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(CountPhaseTaskProgressHandler::class)]
final readonly class CountPhaseTaskProgressCommand extends PlanCommand
{
    public function __construct(public string $taskId, public TaskStatus $previousStatus, public TaskStatus $enteredStatus) {}
}
