<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordProblemObservation;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemSubjectScope;
use PhpOption\Option;

/**
 * Adds the observation to the subject's active problem, made from the observation when the subject has none.
 */
final readonly class RecordProblemObservationHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(new ProblemSubjectScope())]
        private ProblemResolver $problem,

    ) {}

    public function handle(RecordProblemObservationCommand $command): void
    {
        $observation = $command->observation;

        $active = $this->problem->resolve();
        $problem = $active->getOrCall(static fn () => Problem::create($observation));

        $problem->recordObservation($observation);
    }
}
