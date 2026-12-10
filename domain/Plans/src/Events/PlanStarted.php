<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Plans\Concerns\ChangesPlanList;

/**
 * A plan started, and who started it. Raised only once the start has committed, so a listener never receives a start
 * that rolled back.
 *
 * @deprecated
 */
final readonly class PlanStarted implements ClientUpdate, ListSubjectFact, PlanEvent
{
    use ChangesPlanList;

    public function __construct(
        public string $planId,
        public ActorReference $startedBy,
    ) {}
}
