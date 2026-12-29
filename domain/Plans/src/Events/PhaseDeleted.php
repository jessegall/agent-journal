<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A phase was deleted with its tasks.
 */
final readonly class PhaseDeleted implements PlanEvent
{
    public function __construct(public string $planId, public string $phaseId, public string $mainActorId) {}
}
