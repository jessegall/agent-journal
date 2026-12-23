<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\OwnerInboxReader;

/**
 * Tells whether an agent is about to start for the first time in a chat, before a worker takes its turn.
 */
final readonly class ExpectedStartReader
{
    public function __construct(
        private StartCauseReader $causes,
        private AgentRunnerResolver $runners,
        private OwnerInboxReader $ownerInboxes,
    ) {}

    /**
     * Whether the next turn of the agent in the inbox is its first start in a chat with its owner. False for an agent that
     * runs in a place of its own, which the journal does not start.
     */
    public function isFirstStart(string $actorId, string $inboxId): bool
    {
        if (AgentStart::query()->forActorId($actorId)->inInbox($inboxId)->exists()) {
            return false;
        }

        return $this->causes->causeOf($actorId, $inboxId, [])->is(StartCause::First)
            && $this->ownerInboxes->isOwnerIn($inboxId, $actorId)
            && $this->runners->claimingRunnerOf($actorId)->isEmpty();
    }

    /**
     * Whether the agent's start in the inbox is still to come: it is recorded, and no worker began it.
     */
    public function isToCome(string $actorId, string $inboxId): bool
    {
        return AgentStart::query()->forActorId($actorId)->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->filter(static fn (AgentStart $start): bool => $start->stepsThatAre(StartStepStatus::Running) === [])
            ->isDefined();
    }
}
