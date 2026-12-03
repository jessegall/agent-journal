<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use App\Support\ActorReference;

/**
 * A plan was finished, and who finished it. Raised only once the change has committed.
 */
final readonly class PlanFinished implements ClientUpdate, PlanEvent
{
    public function __construct(
        public string $planId,
        public ActorReference $finishedBy,
    ) {}
}
