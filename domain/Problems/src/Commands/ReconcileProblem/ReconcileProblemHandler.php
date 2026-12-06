<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ReconcileProblem;

use App\Support\Resolver\Attributes\Locked;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Enums\ProblemCheckType;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Support\InstallationProblemScanner;

/**
 * Locks the subject at its source, then its active occurrence: a repair no fact settled is settled, evidence that
 * cannot be read changes nothing more, a present problem opens or updates the occurrence keeping its first time and
 * is queued for the journal's own repair when it may fix it, and an absent one clears it.
 */
final readonly class ReconcileProblemHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Problem>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProblemResolver $problem,

        // ----------[ Dependencies ]----------

        private InstallationProblemScanner $installation,

    ) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $check = $this->installation->lockSubject($command->subject, $command->scan);
        $problem = $this->problem->active($command->subject)->optional()->resolve();

        if ($check->type === ProblemCheckType::Unavailable) {
            return;
        }

        if ($check->type === ProblemCheckType::Present) {
            $observation = $check->observed();
            $current = $problem->getOrCall(static fn () => Problem::create($observation));
            $current->recordObservation($observation);

            return;
        }

        $clearedBecause = $check->clearedBecause();
        $now = $command->scan->now();
        $problem->forAll(static fn (Problem $open) => $open->close(ProblemStatus::Cleared, $clearedBecause, $now));
    }
}
