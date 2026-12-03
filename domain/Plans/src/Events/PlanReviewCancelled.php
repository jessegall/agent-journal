<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan's review was cancelled before a decision and the plan is Planned again. Raised only once that has committed.
 */
final readonly class PlanReviewCancelled implements ClientUpdate, PlanEvent, PlanReviewEvent
{
    public function __construct(
        public string $planId,
        public string $editionId,
    ) {}
}
