<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A plan's title, brief or status changed.
 */
final readonly class PlanUpdated implements PlanEvent
{
    public function __construct(public string $planId, public string $status, public string $previousStatus) {}
}
