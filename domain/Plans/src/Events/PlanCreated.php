<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A plan was created.
 */
final readonly class PlanCreated implements PlanEvent
{
    /**
     * @param  string  $planId
     * @param  int  $number
     * @param  string  $mainActorId
     * @param  Option<string>  $inboxId
     */
    public function __construct(
        public string $planId,
        public int $number,
        public string $mainActorId,
        public Option $inboxId = new None(),
    ) {}
}
