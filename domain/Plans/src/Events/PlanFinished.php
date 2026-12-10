<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Concerns\ChangesPlanList;

/**
 * A plan was finished, and who finished it. Raised only once the change has committed.
 *
 * @deprecated
 */
final readonly class PlanFinished implements ClientUpdate, ListSubjectFact, PlanEvent
{
    use ChangesPlanList;

    public function __construct(
        public string $planId,
        public ActorReference $finishedBy,
    ) {}
}
