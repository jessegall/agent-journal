<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * Reads whether an agent is about to start for the first time in a chat, before a worker takes its turn.
 */
final readonly class ExpectedStartReader
{
    public function __construct(
        private StartCauseReader $causes,
        private AgentRunnerResolver $runners,
        private WalkedAgentReader $agents,
    ) {}

    /**
     * Whether the turn the message brings the agent is its first start in a chat with its owner. False for an agent that
     * runs in a place of its own, which the journal does not start.
     */
    public function isFirstStart(string $actorId, MessageCreated $message): bool
    {
        $owner = $this->agents->agentOf($actorId)
            ->flatMap(static fn (Agent $agent): Option => $agent->owner_actor_id)
            ->filter(in_array(?, $message->memberActorIds, true));

        if ($owner->isEmpty() || AgentStart::query()->forActorId($actorId)->inInbox($message->inboxId)->exists()) {
            return false;
        }

        return $this->causes->causeOf($actorId, $message->inboxId, [])->is(StartCause::First)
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
