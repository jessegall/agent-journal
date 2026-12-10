<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Concerns\ChangesPlanList;
use Domain\Plans\Contracts\PlanReviewEvent;
use Domain\Plans\Enums\PlanReviewStatus;

/**
 * A plan's review edition was decided, approved or sent back for changes, and the plan is Planned again. Raised only
 * once the decision has committed.
 *
 * @deprecated
 */
final readonly class PlanReviewDecided implements ClientUpdate, ListSubjectFact, PlanEvent, PlanReviewEvent
{
    use ChangesPlanList;

    public function __construct(
        public string $planId,
        public string $editionId,
        public PlanReviewStatus $decision,
    ) {}
}
