<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ReconcileProblem;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Dtos\ProblemCheck;
use Domain\Problems\Enums\ProblemCheckType;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Resolvers\Scopes\ProblemSubjectScope;
use Domain\Problems\Support\InstallationProblemScanner;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Problem::class, [new ProblemSubjectScope()])]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::EngineCleanup, 'problem scan')]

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

        #[Optional, Lock]
        private ProblemResolver $problem,

        // ----------[ Dependencies ]----------

        private InstallationProblemScanner $installation,

    ) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $check = $this->installation->lockSubject($command->subject, $command->scan);

        $problem = $this->problem->resolve();

        if ($check->type === ProblemCheckType::Unavailable) {
            return;
        }

        if ($check->type === ProblemCheckType::Present) {
            $this->recordObservation($problem, $check->observed());

            return;
        }

        $this->clearProblem($problem, $check, $command);
    }

    /** @param Option<Problem> $problem */
    private function recordObservation(Option $problem, ProblemObservation $observation): void
    {
        $current = $problem->getOrCall(static fn () => Problem::create($observation));
        $current->recordObservation($observation);
    }

    /** @param Option<Problem> $problem */
    private function clearProblem(Option $problem, ProblemCheck $check, ReconcileProblemCommand $command): void
    {
        if ($problem->isDefined()) {
            $problem->get()->close(ProblemStatus::Cleared, $check->clearedBecause(), $command->scan->now());
        }
    }
}
