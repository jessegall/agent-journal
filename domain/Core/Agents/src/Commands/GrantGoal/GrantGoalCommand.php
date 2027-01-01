<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\GrantGoal;

use App\Engine\Bus\Attributes\Atomic;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Dto\GoalOffer;

/**
 * Gives an agent the offered goal when it may still take one; says whether it got it.
 *
 * @extends AgentCommand<bool>
 */
#[Atomic]
final readonly class GrantGoalCommand extends AgentCommand
{
    public function __construct(public GoalOffer $offer, public bool $isWithinTurn) {}
}
