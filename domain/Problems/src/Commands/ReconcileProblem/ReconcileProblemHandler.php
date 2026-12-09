<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ReconcileProblem;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Dtos\ProblemFinding;
use Domain\Problems\Enums\ProblemFindingType;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemSubjectScope;
use Domain\Problems\Support\InstallationProblemScanner;
use PhpOption\Option;

/**
 * Locks the subject at its source, then its active occurrence: a repair no fact settled is settled, evidence that
 * cannot be read changes nothing more, a present problem opens or updates the occurrence keeping its first time and
 * is queued for the journal's own repair when it may fix it, and an absent one clears it.
 */
final readonly class ReconcileProblemHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(new ProblemSubjectScope())]
        private ProblemResolver $problem,

        // ----------[ Dependencies ]----------

        private InstallationProblemScanner $installation,

    ) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $validation = $this->installation->lockSubject($command->subject, $command->scan);

        $problem = $this->problem->resolve();

        if ($validation->type === ProblemFindingType::Unavailable) {
            return;
        }

        if ($validation->type === ProblemFindingType::Present) {
            $this->recordObservation($problem, $validation->observed());

            return;
        }

        $this->clearProblem($problem, $validation, $command);
    }

    /** @param Option<Problem> $problem */
    private function recordObservation(Option $problem, ProblemObservation $observation): void
    {
        $current = $problem->getOrCall(static fn () => Problem::create($observation));
        $current->recordObservation($observation);
    }

    /**
     * @param  Option<Problem>  $problem
     */
    private function clearProblem(Option $problem, ProblemFinding $validation, ReconcileProblemCommand $command): void
    {
        if ($problem->isDefined()) {
            $problem->get()->close(ProblemStatus::Cleared, $validation->clearedBecause(), $command->scan->now());
        }
    }
}
