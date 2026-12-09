<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskVerification;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Makes a process run the caller opened a check of the caller's current run of a task, under the check's name; the
 * run's published result becomes the task's proof once it comes.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[HandledBy(RunTaskVerificationHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::ChangeRun)]
final readonly class RunTaskVerificationCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public string $processRunId,
        public int $runNumber,
        #[Max(200)]
        public string $operation,
    ) {}

}
