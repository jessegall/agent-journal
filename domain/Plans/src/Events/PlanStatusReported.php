<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plans\Enums\PlanStatus;

/**
 * A plan reached a status that may concern its owner.
 */
final readonly class PlanStatusReported implements PlanEvent
{
    /**
     * @param  string  $planId
     * @param  string  $mainActorId
     * @param  string  $ownerId
     * @param  PlanStatus  $status
     * @param  Option<string>  $causerId
     */
    public function __construct(
        public string $planId,
        public string $mainActorId,
        public string $ownerId,
        public PlanStatus $status,
        public Option $causerId = new None(),
    ) {}
}
