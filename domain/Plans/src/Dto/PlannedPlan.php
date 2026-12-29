<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;

/**
 * A plan to write whole, with its phases in their order.
 */
final class PlannedPlan extends JournalDto
{
    /**
     * @param  string  $title
     * @param  string  $brief
     * @param  string  $projectId  the project its tasks are for
     * @param  list<PlannedPhase>  $phases
     */
    public function __construct(
        public readonly string $title,
        public readonly string $brief,
        public readonly string $projectId,
        public readonly array $phases,
    ) {}
}
