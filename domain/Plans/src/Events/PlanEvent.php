<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Plans\Models\Plan;

/**
 * Something happened to a plan, its phases or their tasks.
 */
#[PlacedIn(Plan::class, 'planId')]
interface PlanEvent extends BusMessage
{
    /**
     * The id of the plan the event is about.
     */
    public string $planId { get; }
}
