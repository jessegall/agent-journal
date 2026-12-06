<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\States\Contracts\Events\Event;
use Domain\Plans\PlanEntity;

/**
 * A step of a plan review: requested, decided or cancelled.
 */
interface PlanReviewEvent extends Event, PlanEntity
{
    public string $planId { get; }

    public string $editionId { get; }
}
