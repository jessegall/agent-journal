<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Scripts\Contracts\ScriptAvailable;

/**
 * A plan was cancelled, and who cancelled it. Raised only once the change has committed.
 */
final readonly class PlanCancelled implements ClientUpdate, PlanEvent, ScriptAvailable
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public ActorReference $cancelledBy,
    ) {}
}
