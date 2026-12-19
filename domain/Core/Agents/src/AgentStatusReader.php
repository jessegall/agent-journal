<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\KnownFrameReader;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentRunnerResolver;

/**
 * Reads how an agent stands now: what it waits for, whether it owes a reply, and whether it runs in the journal.
 */
final readonly class AgentStatusReader
{
    public function __construct(
        private ActorResolver $actors,
        private KnownFrameReader $frames,
        private AgentRunnerResolver $runners,
    ) {}

    /**
     * What the agent says it waits for, the newest wait first; none while it waits for nothing.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function awaited(string $actorId): Option
    {
        $wait = array_find(
            $this->statesOf($actorId),
            static fn (ActorState $state): bool => $state instanceof WaitingState,
        );

        return Option::fromValue($wait)->map(static fn (WaitingState $state): string => $state->title);
    }

    /**
     * Whether the agent owes the inbox a reply it does not work on yet.
     */
    public function owesReplyIn(string $actorId, string $inboxId): bool
    {
        return array_any(
            $this->statesOf($actorId),
            static fn (ActorState $state): bool => $state instanceof ReplyOwingState && $state->awaitsTurnIn($inboxId),
        );
    }

    /**
     * Whether the agent runs in a place of its own, such as a terminal, rather than in the journal's containers.
     */
    public function runsElsewhere(string $actorId): bool
    {
        return $this->runners->claimingRunnerOf($actorId)->isDefined();
    }

    /**
     * The states of the agent's stack, top first.
     *
     * @param  string  $actorId
     * @return list<ActorState>
     */
    private function statesOf(string $actorId): array
    {
        return $this->frames->statesOf($this->actors->actorOf($actorId));
    }
}
