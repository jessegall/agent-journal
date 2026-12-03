<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A plan started, and who started it. Raised only once the start has committed, so a listener never receives a start
 * that rolled back.
 */
final readonly class PlanStarted implements ClientUpdate, PlanEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public ActorReference $startedBy,
    ) {}
}
