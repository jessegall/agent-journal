<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ReconcileProblem;

use App\Support\Resolver\Attributes\Resolver;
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
    public function __construct(
        private InstallationProblemScanner $installation,
        #[Resolver(lock: true)]
        private ProblemResolver $problemResolver,
    ) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $check = $this->installation->lockSubject($command->subject, $command->scan);
        $problem = $this->problemResolver->active($command->subject)->optional()->resolve()->getOrElse(null);

        if ($check->type === ProblemCheckType::Unavailable) {
            return;
        }

        if ($check->type === ProblemCheckType::Present) {
            $observation = $check->observed();
            $current = $problem ?? Problem::create($observation);
            $current->recordObservation($observation);

            return;
        }

        $problem?->close(ProblemStatus::Cleared, $check->clearedBecause(), $command->scan->now());
    }
}
