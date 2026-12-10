<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserErrors;

use App\Bus\Attributes\Atomic;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ObserveProblem\ObserveProblemCommand;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Generator;

/**
 * Opens each error's problem, or records it again on the one already open for the same message and source.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RecordBrowserErrorsHandler extends ProblemCommandHandler
{
    /**
     * @return Generator<int, ObserveProblemCommand, mixed, void>
     */
    public function handle(RecordBrowserErrorsCommand $command): Generator
    {
        $now = CarbonImmutable::now();

        foreach ($command->errors as $error) {
            yield ObserveProblemCommand::of($error->observedAt($now));
        }
    }
}
