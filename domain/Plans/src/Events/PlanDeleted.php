<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A plan was deleted with its phases.
 */
final readonly class PlanDeleted implements PlanEvent
{
    public function __construct(public string $planId, public int $number) {}
}
