<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;

/**
 * A phase of a plan as other domains get it.
 */
final class PlanPhase extends JournalDto
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $goal  what is true when the phase is done
     * @param  int  $position  its place in the plan
     * @param  list<string>  $taskIds  in their order; that of a deleted task stays among them
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $goal,
        public readonly int $position,
        public readonly array $taskIds,
    ) {}
}
