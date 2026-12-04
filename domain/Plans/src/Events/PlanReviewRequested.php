<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Scripts\Contracts\ScriptAvailable;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan was put up for review by the reviewers it names. Raised only once the request has committed.
 */
final readonly class PlanReviewRequested implements ClientUpdate, PlanEvent, PlanReviewEvent, ScriptAvailable
{
    use DefersUntilCommit;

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
