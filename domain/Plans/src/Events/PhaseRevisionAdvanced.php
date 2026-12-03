<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A phase moved on to its next revision.
 */
final readonly class PhaseRevisionAdvanced implements PlanEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public string $phaseId,
    ) {}
}
