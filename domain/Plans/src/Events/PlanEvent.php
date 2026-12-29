<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Plans\Models\Plan;

/**
 * Something happened to a plan, its phases or their tasks.
 */
#[PlacedIn(Plan::class, 'planId')]
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(property: 'mainActorId', type: 'actor')]
#[PlacedIn(property: 'previousMainActorId', type: 'actor')]
interface PlanEvent extends BusMessage
{
    /**
     * The id of the plan the event is about.
     */
    public string $planId { get; }

    /**
     * The main actor under which the plan is listed.
     */
    public string $mainActorId { get; }
}
