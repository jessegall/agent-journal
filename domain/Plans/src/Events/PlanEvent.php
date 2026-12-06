<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\States\Contracts\Events\Event;
use Domain\Plans\PlanEntity;

/**
 * A fact about plans, their phases and reviews: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface PlanEvent extends Event, PlanEntity
{
    public string $planId { get; }
}
