<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A plan's title, brief or type changed.
 */
final readonly class PlanDescribed implements PlanEvent
{
    use DefersUntilCommit;

    public function __construct(public string $planId, public int $revision) {}
}
