<?php

declare(strict_types=1);

namespace App\Problems\Commands\ReconcileProblem;

use App\Bus\Contracts\CommandHandler;
use App\Models\Problems\Problem;
use App\Problems\Enums\ProblemCheckType;
use App\Problems\Enums\ProblemStatus;
use App\Problems\ProblemSources;

/**
 * Locks the subject at its source, then its active occurrence: evidence that cannot be read changes nothing, a
 * present problem opens or updates the occurrence keeping its first time, and an absent one clears it.
 */
final readonly class ReconcileProblemHandler implements CommandHandler
{
    public function __construct(private ProblemSources $sources) {}

    public function handle(ReconcileProblemCommand $command): void
    {
        $check = $this->sources->lockSubject($command->subject, $command->scan)->check;
        $problem = Problem::lockActive($command->subject);

        if ($check->type === ProblemCheckType::Unavailable) {
            return;
        }

        if ($check->observation !== null) {
            $current = $problem ?? Problem::create($check->observation);
            $current->observe($check->observation);

            return;
        }

        $problem?->close(ProblemStatus::Cleared, $check->explanation, $command->scan->now);
    }
}
