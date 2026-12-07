<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Takes a task out of the caller's focus as its work leaves the caller's stack, after its run may have ended; a task
 * in nobody's focus, or in another agent's, is left as it is.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(ClearTaskFocusHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::Read)]
final readonly class ClearTaskFocusCommand extends TaskCommand
{
    public function __construct(public string $taskId) {}
}
