<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Support\Data\RecordIdentity;
use Domain\Tasks\TaskCommand;

/**
 * Adds a line to the log of the caller's current run of a task, kept against that run as it is now.
 *
 * @extends TaskCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class LogTaskRunCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        public string $text,
    ) {}

}
