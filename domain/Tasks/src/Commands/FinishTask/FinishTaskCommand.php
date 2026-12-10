<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FinishTask;

use Domain\Tasks\TaskCommand;

/**
 * Finishes the caller's current run of a task with a result note; the task's work ends on every stack.
 *
 * @extends TaskCommand<null>
 *
 * @deprecated
 */
final readonly class FinishTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        public string $note,
        public int|null $expectedRevision = null,
    ) {}

}
