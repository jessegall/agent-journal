<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Concerns\ChangesPlanList;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan's review was cancelled before a decision and the plan is Planned again. Raised only once that has committed.
 *
 * @deprecated
 */
final readonly class PlanReviewCancelled implements ClientUpdate, ListSubjectFact, PlanEvent, PlanReviewEvent
{
    use ChangesPlanList;

    public function __construct(
        public string $planId,
        public string $editionId,
    ) {}
}
