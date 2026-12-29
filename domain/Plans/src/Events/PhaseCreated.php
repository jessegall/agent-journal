<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A phase was created at a plan's end.
 */
final readonly class PhaseCreated implements PlanEvent
{
    public function __construct(public string $planId, public string $phaseId, public string $mainActorId) {}
}
