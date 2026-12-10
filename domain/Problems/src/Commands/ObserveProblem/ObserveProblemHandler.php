<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ObserveProblem;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemSubjectScope;
use PhpOption\Option;

/**
 * Takes the subject's active problem, or makes one from the observation, and records the observation on it.
 */
final readonly class ObserveProblemHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(new ProblemSubjectScope())]
        private ProblemResolver $problem,

    ) {}

    public function handle(ObserveProblemCommand $command): void
    {
        $observation = $command->observation();

        $active = $this->problem->resolve();

        $problem = $active->getOrCall(static fn () => Problem::create($observation));

        $problem->recordObservation($observation);
    }
}
