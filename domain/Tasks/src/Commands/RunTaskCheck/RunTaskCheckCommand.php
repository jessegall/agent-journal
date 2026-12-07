<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskCheck;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\ReadsTaskTarget;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Makes a process run the caller opened a check of the caller's current run of a task, under the check's name; the
 * run's published result becomes the task's proof once it comes.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class RunTaskCheckCommand extends TaskCommand implements TaskTarget
{
    use ReadsTaskTarget;

    public function __construct(
        public string $taskId,
        public string $processRunId,
        public int $runNumber,
        #[Max(200)]
        public string $operation,
    ) {}

}
