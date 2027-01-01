<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalStop;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The goals agents have, of every kind.
 */
#[Scoped]
#[Bind(Support\GoalList::class)]
interface GoalList
{
    /**
     * What the agent is to go on with when it wants to stop, read once for all states that answer the stop.
     */
    public function atStop(string $actorId): GoalStop;

    /**
     * Whether a reminder shown to the agent since it last worked already covered the goal.
     */
    public function isReminded(string $actorId, GoalItem $goal): bool;
}
