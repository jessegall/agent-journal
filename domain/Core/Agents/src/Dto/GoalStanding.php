<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What one kind of goal knows of a target.
 */
final class GoalStanding extends JournalDto
{
    /**
     * @param  bool  $isHeld  whether the holder has the target as a goal of this kind, can go on with it and the viewer
     *                        may read it
     * @param  int  $ahead  how many goals of this kind come before it
     * @param  Option<GoalCurrent>  $current  what the holder is at among the goals of this kind
     */
    public function __construct(
        public readonly bool $isHeld,
        public readonly int $ahead,
        public readonly Option $current = new None(),
    ) {}
}
