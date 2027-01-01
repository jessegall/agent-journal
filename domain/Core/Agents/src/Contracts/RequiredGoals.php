<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Drivers\HookCall;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Dto\RequiredStop;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The required goals agents have, from the states that hold them.
 */
#[Scoped]
#[Bind(Support\RequiredGoalList::class)]
interface RequiredGoals
{
    /**
     * What the agent owes, the oldest first.
     *
     * @param  string  $actorId
     * @return list<RequiredGoalItem>
     */
    public function of(string $actorId): array;

    /**
     * What each of the agents owes, the oldest first, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return array<string, list<RequiredGoalItem>>
     */
    public function ofEach(array $actorIds): array;

    /**
     * What the agent owes when it wants to stop, read once for all states that answer the stop.
     */
    public function atStop(string $actorId, HookCall $call): RequiredStop;

    /**
     * What the agent owes together with what waits because its work is paused, the oldest first.
     *
     * @param  string  $actorId
     * @return list<RequiredGoalItem>
     */
    public function withPausedOf(string $actorId): array;
}
