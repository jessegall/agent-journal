<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReconcileProblem;

use App\Bus\Contracts\CommandHandler;
use App\Problems\Enums\ProblemCheckType;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Models\Problem;
use App\Problems\Sources\InstallationProblems;

/**
 * Locks the subject at its source, then its active occurrence: a repair no fact settled is settled, evidence that
 * cannot be read changes nothing more, a present problem opens or updates the occurrence keeping its first time and
 * is queued for the journal's own repair when it may fix it, and an absent one clears it.
 */
final readonly class ReconcileProblemHandler implements CommandHandler
{
    public function __construct(private InstallationProblems $installation) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $check = $this->installation->lockSubject($command->subject, $command->scan);
        $problem = Problem::findLockedActive($command->subject);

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
