<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserErrors;

use App\Support\Resolver\Attributes\Resolver;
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
    public function __construct(#[Resolver(lock: true)]
        private ProblemResolver $problemResolver) {}

    public function handle(RecordBrowserErrorsCommand $command): void
    {
        $now = CarbonImmutable::now();

        foreach ($command->errors as $error) {
            $this->record($error->observedAt($now));
        }
    }

    private function record(ProblemObservation $observation): void
    {
        $active = $this->problemResolver->active($observation->subject)->optional()->resolve();
        $problem = $active->getOrCall(static fn () => Problem::create($observation));

        $problem->recordObservation($observation);
    }
}
