<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Concerns\ChangesPlanList;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan was put up for review by the reviewers it names. Raised only once the request has committed.
 *
 * @deprecated
 */
final readonly class PlanReviewRequested implements ClientUpdate, ListSubjectFact, PlanEvent, PlanReviewEvent
{
    use ChangesPlanList;

    /**
     * @param  list<ActorReference>  $reviewers
     */
    public function __construct(
        public string $planId,
        public string $editionId,
        public array $reviewers,
        public int $planNumber,
    ) {}
}
