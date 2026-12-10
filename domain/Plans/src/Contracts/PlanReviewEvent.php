<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A step of a plan review: requested, decided or cancelled.
 *
 * @deprecated
 */
interface PlanReviewEvent extends Event
{
    public string $planId { get; }

    public string $editionId { get; }
}
