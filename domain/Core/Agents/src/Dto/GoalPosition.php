<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where a goal stands for the agent that holds it.
 */
final class GoalPosition extends JournalDto
{
    /**
     * @param  int  $ahead  how many duties and goals the agent does first
     * @param  Option<GoalWork>  $current  what it is at now; none when nothing or hidden from the viewer
     */
    public function __construct(
        public readonly int $ahead,
        public readonly Option $current = new None(),
    ) {}
}
