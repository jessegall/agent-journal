<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\ExitStatus;
use App\Support\Execution\PendingPart;
use App\Support\Execution\StepOutcome;

/**
 * A line of only variable assignments sets them in the shell context for the steps after it.
 */
final readonly class AssignVariables implements Pipe
{
    public function handle(PendingPart $toRun): StepOutcome
    {
        return new StepOutcome(
            ExitStatus::Success->status(),
            $toRun->context->withEnvironment([...$toRun->context->environment, ...$toRun->assignments()]),
        );
    }
}
