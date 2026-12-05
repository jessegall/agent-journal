<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserError;

use Carbon\CarbonImmutable;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;

/**
 * Opens the error's problem, or records it again on the one already open for the same message and source.
 */
final readonly class RecordBrowserErrorHandler extends ProblemCommandHandler
{
    public function handle(RecordBrowserErrorCommand $command): void
    {
        $now = CarbonImmutable::now();
        $observation = $command->error->observedAt($now);
        $problem = Problem::findLockedActive($observation->subject) ?? Problem::create($observation);

        $problem->recordObservation($observation);
    }
}
