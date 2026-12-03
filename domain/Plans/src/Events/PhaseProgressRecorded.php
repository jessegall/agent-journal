<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A phase's progress counts were recorded.
 */
final readonly class PhaseProgressRecorded implements PlanEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public string $phaseId,
    ) {}
}
