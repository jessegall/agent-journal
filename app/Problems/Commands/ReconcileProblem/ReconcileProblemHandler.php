<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReconcileProblem;

use App\Bus\Contracts\CommandHandler;
use App\Models\Problems\Problem;
use App\Problems\Enums\ProblemCheckType;
use App\Problems\Enums\ProblemStatus;
use App\Problems\ProblemRepairs;
use App\Problems\ProblemSources;

/**
 * Locks the subject at its source, then its active occurrence: a repair no fact settled is settled, evidence that
 * cannot be read changes nothing more, a present problem opens or updates the occurrence keeping its first time and
 * is queued for the journal's own repair when it may fix it, and an absent one clears it.
 */
final readonly class ReconcileProblemHandler implements CommandHandler
{
    public function __construct(private ProblemSources $sources, private ProblemRepairs $repairs) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $locked = $this->sources->lockSubject($command->subject, $command->scan);
        $check = $locked->check;
        $problem = Problem::findLockedActive($command->subject);

        if ($problem !== null) {
            $this->repairs->settleIfDue($problem, $locked->instruction);
        }

        if ($check->type === ProblemCheckType::Unavailable) {
            return;
        }

        if ($check->observation !== null) {
            $current = $problem ?? Problem::create($check->observation);
            $current->recordObservation($check->observation);
            $this->repairs->queueAutomatic($current, $command->scan->now());

            return;
        }

        $problem?->close(ProblemStatus::Cleared, $check->explanation, $command->scan->now());
    }
}
