<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A plan was created.
 */
final readonly class PlanCreated implements PlanEvent
{
    public function __construct(public string $planId, public int $number) {}
}
