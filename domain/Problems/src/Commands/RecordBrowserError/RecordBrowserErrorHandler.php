<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserError;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemSubjectScope;
use PhpOption\Option;

/**
 * Adds the error, seen now, to its active problem, made from the error when it has none.
 */
final readonly class RecordBrowserErrorHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(new ProblemSubjectScope())]
        private ProblemResolver $problem,

    ) {}

    public function handle(RecordBrowserErrorCommand $command): void
    {
        $now = CarbonImmutable::now();

        $observation = $command->error->observedAt($now);

        $active = $this->problem->resolve();

        $problem = $active->getOrCall(static fn () => Problem::create($observation));

        $problem->recordObservation($observation);
    }
}
