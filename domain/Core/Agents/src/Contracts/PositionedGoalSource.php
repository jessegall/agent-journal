<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalStanding;

/**
 * A kind of goal that says how many of its goals come before another, read for all holders in one query.
 */
interface PositionedGoalSource extends GoalItemSource
{
    /**
     * For each target what this kind knows of it: whether its holder has it as a goal of this kind, how many goals of
     * this kind come first, and which of them the holder is at. Count only what the viewer may read.
     *
     * @param  Actor  $viewer
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $covered  records, as text, that a message the agent owes already stands for
     * @return array<string, GoalStanding>  by the record of the target as text
     */
    public function standingsOf(Actor $viewer, array $targets, array $covered): array;
}
