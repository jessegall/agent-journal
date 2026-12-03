<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan review edition's approval no longer matches the plan, which changed after it.
 */
final readonly class PlanReviewEditionOutdated implements PlanEvent, PlanReviewEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public string $editionId,
    ) {}
}
