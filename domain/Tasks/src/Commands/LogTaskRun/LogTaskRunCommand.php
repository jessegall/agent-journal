<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Adds a line to the log of the caller's current run of a task, kept against that run as it is now.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeRun)]
final readonly class LogTaskRunCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        public string $text,
    ) {}

}
