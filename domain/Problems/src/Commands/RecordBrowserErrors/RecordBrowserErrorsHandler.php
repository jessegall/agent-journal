<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserErrors;

use Carbon\CarbonImmutable;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;

/**
 * Opens each error's problem, or records it again on the one already open for the same message and source.
 */
final readonly class RecordBrowserErrorsHandler extends ProblemCommandHandler
{
    public function handle(RecordBrowserErrorsCommand $command): void
    {
        $now = CarbonImmutable::now();

        foreach ($command->errors as $error) {
            $this->record($error->observedAt($now));
        }
    }

    private function record(ProblemObservation $observation): void
    {
        $problem = ProblemResolver::active($observation->subject)->locked()->optional()->resolve()->getOrElse(null) ?? Problem::create($observation);

        $problem->recordObservation($observation);
    }
}
