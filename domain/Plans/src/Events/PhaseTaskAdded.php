<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A task was added at a phase's end.
 */
final readonly class PhaseTaskAdded implements PlanEvent
{
    public function __construct(
        public string $planId,
        public string $phaseId,
        public string $taskId,
        public string $mainActorId,
    ) {}
}
