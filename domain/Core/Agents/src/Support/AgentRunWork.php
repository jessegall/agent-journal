<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\RunWorkSource;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\WaitingState;
use Override;

/**
 * What is still to come for an agent between two prompts: the end of a command it waits for, and news held for it.
 */
final readonly class AgentRunWork implements RunWorkSource
{
    public function __construct(private KnownFrameReader $frames, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasWorkFor(DriverRun $run): bool
    {
        $actor = $this->actors->actorOf($run->actor_id);
        $states = $this->frames->statesLike($actor, WaitingState::class, HeldNoticesState::class);

        return array_any($states, self::isStillToCome(...));
    }

    /**
     * Whether the state waits for something, or holds something the agent has not been given yet.
     */
    private static function isStillToCome(ActorState $state): bool
    {
        if ($state instanceof HeldNoticesState) {
            return $state->holdsNotices();
        }

        return $state instanceof WaitingState && ! $state->isFinished();
    }
}
