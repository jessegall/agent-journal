<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\OpenWork;

/**
 * A kind of goal whose domain may give it to somebody else once its agent did not come back.
 */
interface TakenOverGoalSource extends GoalItemSource
{
    /**
     * Gives the goal to somebody else; no for a record of another kind, and when nobody takes it over by itself.
     */
    public function takeOver(OpenWork $work): bool;
}
