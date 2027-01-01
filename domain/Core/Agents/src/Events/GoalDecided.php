<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalOffer;

/**
 * The journal looked for the next goal of an agent with nothing to do.
 */
final readonly class GoalDecided
{
    /**
     * @param  string  $actorId
     * @param  Option<GoalOffer>  $granted  what the agent was given; none when there was nothing for it
     */
    public function __construct(public string $actorId, public Option $granted = new None()) {}
}
