<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A task was taken out of a plan.
 */
final readonly class PlanTaskRemoved implements PlanEvent
{
    public function __construct(public string $planId, public string $taskId, public string $mainActorId) {}
}
