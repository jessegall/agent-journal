<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Data\PlanProgressData;

/**
 * A plan as other domains get it, with how many of its tasks are done, in testing and there in all.
 */
final class PlanStanding extends JournalDto
{
    public function __construct(
        public readonly PlanContract $plan,
        public readonly PlanProgressData $progress,
    ) {}
}
