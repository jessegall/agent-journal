<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use Domain\Tasks\TaskCommand;

/**
 * Keeps an agent's wait to start a task after its start was refused on unfinished prerequisites; it needs the same
 * right as the start it follows.
 *
 * @extends TaskCommand<null>
 *
 * @deprecated
 */
final readonly class RecordTaskStartWaitCommand extends TaskCommand
{
    public function __construct(public string $taskId) {}

}
