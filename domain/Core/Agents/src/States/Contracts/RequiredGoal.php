<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Contracts;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\RequiredGoalItem;

/**
 * A state of an agent that holds it to something with a message before any other goal.
 */
interface RequiredGoal
{
    /**
     * What the agent still owes; at a stop without what that stop answers already.
     *
     * @param  Option<HookCall>  $stop
     * @return list<RequiredGoalItem>
     */
    public function requiredGoals(Option $stop = new None()): array;
}
