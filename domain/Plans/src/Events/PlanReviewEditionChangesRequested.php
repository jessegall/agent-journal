<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;
use Domain\Plans\Contracts\PlanReviewEvent;

/**
 * A plan review edition was sent back with the changes asked for.
 */
final readonly class PlanReviewEditionChangesRequested implements PlanEvent, PlanReviewEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $planId,
        public string $editionId,
    ) {}
}
