<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use Domain\Tasks\TaskCommand;

/**
 * Takes a task out of the caller's focus as its work leaves the caller's stack, after its run may have ended; a task
 * in nobody's focus, or in another agent's, is left as it is.
 *
 * @extends TaskCommand<null>
 *
 * @deprecated
 */
final readonly class ClearTaskFocusCommand extends TaskCommand
{
    public function __construct(public string $taskId) {}
}
