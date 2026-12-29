<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A plan changed hands.
 */
final readonly class PlanOwnerChanged implements PlanEvent
{
    /**
     * @param  string  $planId
     * @param  string  $mainActorId
     * @param  string  $previousMainActorId
     * @param  Option<string>  $inboxId  the creation chat when known
     */
    public function __construct(
        public string $planId,
        public string $mainActorId,
        public string $previousMainActorId,
        public Option $inboxId = new None(),
    ) {}
}
