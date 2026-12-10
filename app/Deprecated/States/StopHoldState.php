<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Messages\Events\MessageSent;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Events\StopHoldReleased;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Contracts\Work\WorkHold;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\StopHoldStart;
use App\Deprecated\States\AgentState;

/**
 * The hold a Stop, or a stop that kept failing, puts on an agent's session: while it is live no turn opens and no
 * retry runs. A user's message in the agent's inbox, a Resume, or the owner's release of this exact hold ends it.
 *
 * @deprecated
 */
#[StateType(self::TYPE, schemaVersion: 1)]
final class StopHoldState extends AgentState implements FinishingState, SubjectState, UniqueState, WorkHold
{
    public const string TYPE = 'core.agents.stop-hold';

    private bool $isReleased = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $holdId;

    public function __construct(StopHoldStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->holdId = $start->holdId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function holdId(): string
    {
        return $this->holdId;
    }

    public function isFinished(): bool
    {
        return $this->isReleased;
    }

    // ----------[ Events ]----------

    /**
     * A user wrote in an inbox the agent is in: the hold ends, so the turn the message asks for opens.
     */
    public function onMessageSent(MessageSent $event): void
    {
        if ($this->wasWrittenByMember($event->sender, $event->inboxId)) {
            $this->isReleased = true;
        }
    }

    /**
     * The owner released this exact hold; a release of another hold leaves it as it is.
     */
    public function onStopHoldReleased(StopHoldReleased $event): void
    {
        if ($this->matchesHold($event->sessionId, $event->holdId)) {
            $this->isReleased = true;
        }
    }

    // ----------[ Internals ]----------

    private function isInInbox(string $inboxId): bool
    {
        $resolveAttachedTo = InboxResolver::one($inboxId)->resolve()->activeActorsOfType(Agent::class);

        return array_any(
            $resolveAttachedTo,
            fn (ActorReference $member) => $member->id === $this->agentId,
        );
    }

    private function wasWrittenByMember(ActorReference $sender, string $inboxId): bool
    {
        return ActorAbility::UsesInboxInBrowser->isHeldBy($sender) && $this->isInInbox($inboxId);
    }

    private function matchesHold(string $sessionId, string $holdId): bool
    {
        return $sessionId === $this->sessionId && $holdId === $this->holdId;
    }
}
